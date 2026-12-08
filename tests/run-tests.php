<?php
/**
 * Integration test suite (runs inside a real WordPress + MySQL/MariaDB install).
 *
 * Usage (from the WordPress root, on a DEVELOPMENT site only):
 *   wp eval-file wp-content/plugins/wpdesigner-lead-manager/tests/run-tests.php
 *
 * Every test creates its own records and removes them afterwards. Results are
 * printed as PASS/FAIL lines; the process exits non-zero when anything fails.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Activities;
use WPDesigner\LeadManager\Csv_Export;
use WPDesigner\LeadManager\Database;
use WPDesigner\LeadManager\Followups;
use WPDesigner\LeadManager\Form_Fields;
use WPDesigner\LeadManager\Form_Style;
use WPDesigner\LeadManager\Front\Form_Handler;
use WPDesigner\LeadManager\Front\Shortcode;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Notes;
use WPDesigner\LeadManager\Notifications;
use WPDesigner\LeadManager\Privacy;
use WPDesigner\LeadManager\Security;
use WPDesigner\LeadManager\Settings;
use WPDesigner\LeadManager\Stats;

defined( 'ABSPATH' ) || exit;

if ( 'production' === wp_get_environment_type() ) {
	WP_CLI::error( 'Refusing to run tests on a production environment.' );
}

global $wpdb, $wdlm_results, $wdlm_created;
$wdlm_results = array(
	'pass' => 0,
	'fail' => 0,
	'log'  => array(),
);
$wdlm_created = array();

function t_assert( string $name, bool $cond, string $detail = '' ): void {
	global $wdlm_results;
	$wdlm_results[ $cond ? 'pass' : 'fail' ]++;
	$line                  = ( $cond ? 'PASS' : 'FAIL' ) . '  ' . $name . ( $cond || '' === $detail ? '' : '  -- ' . $detail );
	$wdlm_results['log'][] = $line;
	WP_CLI::log( $line );
}
function t_section( string $name ): void {
	WP_CLI::log( "\n== {$name} ==" );
}
function t_lead( array $over = array() ): int {
	global $wdlm_created;
	$id = Leads::create(
		array_merge(
			array(
				'name'    => 'Test Lead',
				'email'   => 'test.' . wp_generate_password( 6, false ) . '@example.test',
				'service' => 'SEO Services',
				'source'  => 'manual',
			),
			$over
		)
	);
	if ( is_int( $id ) ) {
		$wdlm_created[] = $id;
	}
	return is_int( $id ) ? $id : 0;
}

$admin      = (int) get_user_by( 'login', 'admin' )->ID;
$subscriber = wp_insert_user(
	array(
		'user_login' => 'wdlm_test_sub_' . wp_generate_password( 4, false, false ),
		'user_pass'  => wp_generate_password(),
		'role'       => 'subscriber',
	)
);
wp_set_current_user( $admin );

/* ------------------------------------------------------------------------ */
t_section( 'Database' );
$status = Database::tables_status();
t_assert( 'All four tables exist', ! in_array( false, $status, true ), wp_json_encode( $status ) );
t_assert( 'DB version option matches code', get_option( Database::VERSION_OPTION ) === WDLM_DB_VERSION );
$cols = $wpdb->get_col( 'SHOW COLUMNS FROM ' . Database::table( 'leads' ) );
foreach ( array( 'id', 'name', 'email', 'phone', 'business_name', 'service', 'budget', 'description', 'source', 'status', 'priority', 'assigned_to', 'consent', 'created_at', 'updated_at', 'ip_hash', 'is_archived' ) as $c ) {
	t_assert( "leads.{$c} column exists", in_array( $c, $cols, true ) );
}
$idx = wp_list_pluck( $wpdb->get_results( 'SHOW INDEX FROM ' . Database::table( 'leads' ) ), 'Key_name' );
foreach ( array( 'status', 'priority', 'created_at', 'email', 'archived_created' ) as $k ) {
	t_assert( "leads index {$k} exists", in_array( $k, $idx, true ) );
}
$fidx = wp_list_pluck( $wpdb->get_results( 'SHOW INDEX FROM ' . Database::table( 'followups' ) ), 'Key_name' );
t_assert( 'followups status_due index exists', in_array( 'status_due', $fidx, true ) );

// Upgrade path: simulate an older schema version with an existing lead, re-run upgrade.
$keep = t_lead( array( 'name' => 'Upgrade Survivor' ) );
$before = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Database::table( 'leads' ) );
update_option( Database::VERSION_OPTION, '0.9.0' );
// Drop a non-key column to prove dbDelta re-adds it without touching rows.
$wpdb->query( 'ALTER TABLE ' . Database::table( 'leads' ) . ' DROP COLUMN referrer' );
Database::maybe_upgrade();
$after = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Database::table( 'leads' ) );
$cols2 = $wpdb->get_col( 'SHOW COLUMNS FROM ' . Database::table( 'leads' ) );
t_assert( 'Upgrade restores missing column', in_array( 'referrer', $cols2, true ) );
t_assert( 'Upgrade keeps all existing lead rows', $before === $after, "{$before} vs {$after}" );
t_assert( 'Upgrade keeps specific lead', (bool) Leads::get( $keep ) );
t_assert( 'Upgrade bumps version option', get_option( Database::VERSION_OPTION ) === WDLM_DB_VERSION );
Database::install(); // Idempotent re-run.
t_assert( 'Re-running install is idempotent', (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Database::table( 'leads' ) ) === $after );

/* ------------------------------------------------------------------------ */
t_section( 'Lead CRUD' );
$id   = t_lead( array( 'name' => 'Riya Sen', 'phone' => '+91 98765 43210', 'business_name' => 'Sen Studio', 'budget' => '₹50,000', 'description' => "Line 1\nLine 2" ) );
$lead = Leads::get( $id );
t_assert( 'Insert lead returns ID', $id > 0 );
t_assert( 'Inserted values stored', $lead && 'Riya Sen' === $lead['name'] && 'Sen Studio' === $lead['business_name'] );
t_assert( 'Default status applied', 'new' === $lead['status'] );
t_assert( 'created_at stored in UTC', abs( strtotime( $lead['created_at'] . ' UTC' ) - time() ) < 120 );
t_assert( 'Create logs activity', 'created' === ( Activities::for_lead( $id )[0]['action'] ?? '' ) );

$bad = Leads::create( array( 'name' => 'X', 'email' => 'not-an-email' ) );
t_assert( 'Invalid email rejected', is_wp_error( $bad ) && in_array( 'email', $bad->get_error_codes(), true ) );
$bad = Leads::create( array( 'name' => '', 'email' => 'a@example.test' ) );
t_assert( 'Missing name rejected', is_wp_error( $bad ) );
$bad = Leads::create( array( 'name' => 'X', 'email' => 'a@example.test', 'status' => 'hacked' ) );
t_assert( 'Invalid status rejected', is_wp_error( $bad ) );
$bad = Leads::create( array( 'name' => 'X', 'email' => 'a@example.test', 'assigned_to' => $subscriber ) );
t_assert( 'Assigning to a subscriber rejected', is_wp_error( $bad ) );
$bad = Leads::create( array( 'name' => 'X', 'email' => 'a@example.test', 'phone' => 'call me maybe' ) );
t_assert( 'Invalid phone rejected', is_wp_error( $bad ) );

$r = Leads::update( $id, array( 'status' => 'contacted' ) );
t_assert( 'Status update', true === $r && 'contacted' === Leads::get( $id )['status'] );
t_assert( 'Status change activity recorded with user', 'status_changed' === Activities::for_lead( $id )[0]['action'] && (int) Activities::for_lead( $id )[0]['user_id'] === $admin );
$r = Leads::update( $id, array( 'priority' => 'urgent' ) );
t_assert( 'Priority update', true === $r && 'urgent' === Leads::get( $id )['priority'] );
t_assert( 'Priority change activity recorded', 'priority_changed' === Activities::for_lead( $id )[0]['action'] );
$r = Leads::update( $id, array( 'assigned_to' => $admin ) );
t_assert( 'Assign to admin', true === $r && (int) Leads::get( $id )['assigned_to'] === $admin );
$r = Leads::update( $id, array( 'priority' => 'extreme' ) );
t_assert( 'Invalid priority update rejected', is_wp_error( $r ) && 'urgent' === Leads::get( $id )['priority'] );
$r = Leads::update( $id, array( 'ip_hash' => str_repeat( 'a', 64 ), 'created_by' => 999 ) );
t_assert( 'Protected columns ignored on update', null === Leads::get( $id )['ip_hash'] && 999 !== (int) Leads::get( $id )['created_by'] );
$r = Leads::update( 999999999, array( 'status' => 'lost' ) );
t_assert( 'Update of missing lead returns 404 error', is_wp_error( $r ) && 'not_found' === $r->get_error_code() );

Leads::set_archived( $id, true );
t_assert( 'Archive lead', 1 === (int) Leads::get( $id )['is_archived'] );
$active = Leads::query( array( 'search' => 'Riya Sen' ) );
t_assert( 'Archived lead hidden from active view', 0 === $active['total'] );
$archived = Leads::query( array( 'search' => 'Riya Sen', 'view' => 'archived' ) );
t_assert( 'Archived lead visible in archived view', 1 === $archived['total'] );
Leads::set_archived( $id, false );
t_assert( 'Restore lead', 0 === (int) Leads::get( $id )['is_archived'] );

/* ------------------------------------------------------------------------ */
t_section( 'Notes, follow-ups, relationships' );
$nid = Notes::add( $id, 'Spoke on phone <script>alert(1)</script>' );
t_assert( 'Add note', is_int( $nid ) && $nid > 0 );
t_assert( 'Note HTML stripped on save', ! str_contains( Notes::get( $nid )['note'], '<script>' ) );
t_assert( 'Empty note rejected', is_wp_error( Notes::add( $id, '   ' ) ) );
t_assert( 'Note on missing lead rejected', is_wp_error( Notes::add( 999999999, 'x' ) ) );
t_assert( 'Note deletion', true === Notes::delete( $nid ) && null === Notes::get( $nid ) );

$due = wp_date( 'Y-m-d H:i', time() + 2 * HOUR_IN_SECONDS );
$fid = Followups::create( $id, $due, 'Send proposal', $admin );
t_assert( 'Schedule follow-up', is_int( $fid ) && $fid > 0 );
$f = Followups::get( $fid );
t_assert( 'Follow-up due stored as UTC', $f && get_date_from_gmt( $f['due_at'], 'Y-m-d H:i' ) === $due );
t_assert( 'Follow-up on missing lead rejected', is_wp_error( Followups::create( 999999999, $due, 'x' ) ) );
t_assert( 'Follow-up invalid date rejected', is_wp_error( Followups::create( $id, '2026-02-31 10:00', 'x' ) ) );
t_assert( 'Follow-up assigned to subscriber rejected', is_wp_error( Followups::create( $id, $due, 'x', $subscriber ) ) );
t_assert( 'Follow-up appears in upcoming', in_array( $fid, array_map( 'intval', wp_list_pluck( Followups::query( array( 'view' => 'upcoming', 'per_page' => 200 ) )['items'], 'id' ) ), true ) );
$od = Followups::create( $id, wp_date( 'Y-m-d H:i', time() - DAY_IN_SECONDS ), 'Overdue call', $admin );
t_assert( 'Overdue follow-up appears in overdue', in_array( $od, array_map( 'intval', wp_list_pluck( Followups::query( array( 'view' => 'overdue', 'per_page' => 200 ) )['items'], 'id' ) ), true ) );
t_assert( 'Complete follow-up', true === Followups::update( $fid, array( 'status' => 'completed' ) ) && 'completed' === Followups::get( $fid )['status'] );
t_assert( 'Invalid follow-up status rejected', is_wp_error( Followups::update( $fid, array( 'status' => 'done!' ) ) ) );
t_assert( 'Cancel follow-up', true === Followups::update( $od, array( 'status' => 'cancelled' ) ) && 'cancelled' === Followups::get( $od )['status'] );

$cascade = t_lead();
Notes::add( $cascade, 'n' );
$cf = Followups::create( $cascade, $due, 'f' );
Leads::delete( $cascade );
t_assert( 'Delete lead', null === Leads::get( $cascade ) );
t_assert( 'Delete cascades notes', 0 === count( Notes::for_lead( $cascade ) ) );
t_assert( 'Delete cascades activities', 0 === count( Activities::for_lead( $cascade ) ) );
t_assert( 'Delete cascades follow-ups', null === Followups::get( $cf ) );

/* ------------------------------------------------------------------------ */
t_section( 'Search, filters, sorting, pagination' );
$tag = 'zq' . wp_generate_password( 5, false, false );
for ( $i = 1; $i <= 25; $i++ ) {
	t_lead(
		array(
			'name'     => "{$tag} Person {$i}",
			'status'   => 0 === $i % 5 ? 'converted' : 'new',
			'priority' => 0 === $i % 2 ? 'high' : 'low',
			'source'   => 0 === $i % 3 ? 'referral' : 'manual',
		)
	);
}
$q = Leads::query( array( 'search' => $tag, 'per_page' => 10 ) );
t_assert( 'Search finds all matching leads', 25 === $q['total'], (string) $q['total'] );
t_assert( 'Pagination: 10 per page', 10 === count( $q['items'] ) && 3 === $q['pages'] );
$q3 = Leads::query( array( 'search' => $tag, 'per_page' => 10, 'page' => 3 ) );
t_assert( 'Pagination: last page has 5', 5 === count( $q3['items'] ) );
t_assert( 'Filter by status', 5 === Leads::query( array( 'search' => $tag, 'status' => 'converted' ) )['total'] );
t_assert( 'Filter by priority', 12 === Leads::query( array( 'search' => $tag, 'priority' => 'high' ) )['total'] );
t_assert( 'Filter by source', 8 === Leads::query( array( 'search' => $tag, 'source' => 'referral' ) )['total'] );
t_assert( 'Combined filters', 2 === Leads::query( array( 'search' => $tag, 'status' => 'converted', 'priority' => 'high' ) )['total'] );
$asc = Leads::query( array( 'search' => $tag, 'orderby' => 'name', 'order' => 'asc', 'per_page' => 3 ) );
t_assert( 'Sort by name ascending', "{$tag} Person 1" === $asc['items'][0]['name'] && "{$tag} Person 10" === $asc['items'][1]['name'] );
$bad = Leads::query( array( 'search' => $tag, 'orderby' => 'name; DROP TABLE wp_users', 'order' => 'sideways' ) );
t_assert( 'Unknown orderby falls back safely', 'created_at' === $bad['args']['orderby'] && 'DESC' === $bad['args']['order'] );
$today = wp_date( 'Y-m-d' );
t_assert( 'Date range filter includes today', 25 === Leads::query( array( 'search' => $tag, 'date_from' => $today, 'date_to' => $today ) )['total'] );
t_assert( 'Date range filter excludes past range', 0 === Leads::query( array( 'search' => $tag, 'date_from' => '2020-01-01', 'date_to' => '2020-01-31' ) )['total'] );

/* ------------------------------------------------------------------------ */
t_section( 'SQL injection & XSS payloads' );
$users_before = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users}" );
$payloads     = array( "' OR '1'='1", "'; DROP TABLE {$wpdb->users}; --", '" UNION SELECT user_pass FROM wp_users --', '%' );
foreach ( $payloads as $p ) {
	$res = Leads::query( array( 'search' => $p, 'status' => $p, 'service' => $p, 'source' => $p ) );
	t_assert( 'Injection payload in filters is inert: ' . substr( $p, 0, 20 ), is_array( $res ) && '' === $wpdb->last_error );
}
t_assert( 'Users table intact after payloads', (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users}" ) === $users_before );
$xss = t_lead( array( 'name' => '<img src=x onerror=alert(1)>Eve', 'business_name' => '"><script>alert(2)</script>' ) );
$row = Leads::get( $xss );
t_assert( 'XSS tags stripped from name on save', ! str_contains( $row['name'], '<img' ) );
t_assert( 'XSS tags stripped from business on save', ! str_contains( $row['business_name'], '<script' ) );
$like = t_lead( array( 'name' => '100% Real' ) );
t_assert( 'LIKE wildcard escaped in search', 1 === Leads::query( array( 'search' => '100%', 'view' => 'all' ) )['total'] );

/* ------------------------------------------------------------------------ */
t_section( 'Dashboard statistics (SQL aggregation)' );
Stats::flush_cache();
$r30 = Stats::resolve_range( '30d' );
$sum = Stats::summary( $r30 );
$exp = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Database::table( 'leads' ) . ' WHERE created_at BETWEEN %s AND %s', $r30['from'], $r30['to'] ) );
t_assert( 'Total matches direct COUNT', $sum['total'] === $exp, "{$sum['total']} vs {$exp}" );
$conv = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Database::table( 'leads' ) . " WHERE status='converted' AND created_at BETWEEN %s AND %s", $r30['from'], $r30['to'] ) );
t_assert( 'Converted matches direct COUNT', $sum['converted'] === $conv );
t_assert( 'Conversion rate computed', abs( $sum['conversion_rate'] - ( $exp ? round( $conv / $exp * 100, 1 ) : 0 ) ) < 0.01 );
t_assert( 'Status buckets sum to total', array_sum( array( $sum['new'], $sum['contacted'], $sum['qualified'], $sum['proposal_sent'], $sum['converted'], $sum['lost'] ) ) === $sum['total'] );
$g = Stats::growth( $r30 );
t_assert( 'Growth has 30 daily buckets', 30 === count( $g ), (string) count( $g ) );
t_assert( 'Growth sums to total', array_sum( wp_list_pluck( $g, 'value' ) ) === $sum['total'] );
$g12 = Stats::growth( Stats::resolve_range( '12m' ) );
t_assert( '12-month growth has 12 monthly buckets', 12 === count( $g12 ), (string) count( $g12 ) );
t_assert( 'By-status has six statuses', 6 === count( Stats::group_by( 'status', $r30 ) ) );
t_assert( 'Group-by rejects unknown column', array() === Stats::group_by( 'user_pass', $r30 ) );
$custom = Stats::resolve_range( 'custom', '2026-01-10', '2026-01-01' );
t_assert( 'Custom range swaps reversed dates', '2026-01-01' === $custom['from_local'] && '2026-01-10' === $custom['to_local'] );
$before_total = Stats::summary( $r30 )['total'];
t_lead();
t_assert( 'Cache invalidated after new lead', Stats::summary( $r30 )['total'] === $before_total + 1 );

/* ------------------------------------------------------------------------ */
t_section( 'Shortcode & form validation' );
$html = do_shortcode( '[wpdesigner_lead_form title="Hello <b>World</b>" button_text="Go"]' );
t_assert( 'Shortcode renders form', str_contains( $html, 'class="wdlm-form"' ) );
t_assert( 'Shortcode escapes attributes', str_contains( $html, 'Hello &lt;b&gt;World&lt;/b&gt;' ) );
t_assert( 'Shortcode has honeypot', str_contains( $html, 'name="website"' ) );
t_assert( 'Shortcode has nonce', str_contains( $html, 'name="nonce"' ) );
t_assert( 'Shortcode enqueues assets only when rendered', wp_script_is( 'wdlm-form', 'enqueued' ) && wp_style_is( 'wdlm-form', 'enqueued' ) );
$h  = new Form_Handler();
$s  = Settings::all();
$ok = $h->validate(
	array(
		'name'        => 'Valid',
		'email'       => 'valid@example.test',
		'service'     => Settings::lines( 'services' )[0],
		'description' => 'Need site',
		'consent'     => '1',
	),
	$s
);
t_assert( 'Valid submission passes validation', ! isset( $ok['_errors'] ) );
$v = $h->validate( array( 'name' => 'A', 'email' => 'bad@', 'description' => 'x', 'consent' => '1' ), $s );
t_assert( 'Invalid email fails validation', isset( $v['_errors']['email'] ) );
$v = $h->validate( array( 'email' => 'a@example.test' ), $s );
t_assert( 'Missing required fields fail validation', isset( $v['_errors']['name'], $v['_errors']['description'], $v['_errors']['consent'] ) );
$v = $h->validate( array( 'name' => 'A', 'email' => 'a@example.test', 'description' => 'x', 'consent' => '1', 'service' => 'Hacking' ), $s );
t_assert( 'Unknown service option rejected', isset( $v['_errors']['service'] ) );
$v = $h->validate( array( 'name' => 'A', 'email' => 'a@example.test', 'description' => 'x', 'consent' => '1', 'page_url' => 'https://evil.example/x', 'referrer' => 'https://google.com/search?q=secret' ), $s );
t_assert( 'Off-site page URL discarded', '' === $v['page_url'] );
t_assert( 'Referrer query string removed', 'https://google.com/search' === $v['referrer'] );
$tok = Form_Handler::time_token( 1700000000 );
t_assert( 'Time token verifies', 1700000000 === Form_Handler::verify_time_token( $tok ) );
t_assert( 'Forged time token rejected', 0 === Form_Handler::verify_time_token( '1700000000.0000000000aaaaaaaaaa' ) );

/* ------------------------------------------------------------------------ */
t_section( 'Rate limiting' );
$_SERVER['REMOTE_ADDR'] = '203.0.113.' . wp_rand( 1, 250 );
$bucket                 = 'test_' . wp_generate_password( 6, false, false );
$allowed                = 0;
for ( $i = 0; $i < 5; $i++ ) {
	$allowed += Security::rate_limit( $bucket, 3, 60 ) ? 1 : 0;
}
t_assert( 'Rate limiter allows exactly the limit', 3 === $allowed, (string) $allowed );
t_assert( 'Rate limit 0 disables limiting', Security::rate_limit( $bucket, 0, 60 ) );
$h1 = Security::ip_hash();
$f  = static fn() => '198.51.100.7';
add_filter( 'wdlm_client_ip', $f );
$h2 = Security::ip_hash();
remove_filter( 'wdlm_client_ip', $f );
t_assert( 'wdlm_client_ip filter changes visitor identity', $h1 !== $h2 && Security::ip_hash() === $h1 );
add_filter( 'wdlm_client_ip', static fn() => 'not-an-ip' );
t_assert( 'Invalid client IP falls back safely', '0.0.0.0' === Security::client_ip() );
remove_all_filters( 'wdlm_client_ip' );
t_assert( 'IP hash is 64 hex chars, not the IP', 1 === preg_match( '/^[a-f0-9]{64}$/', Security::ip_hash() ) && ! str_contains( Security::ip_hash(), '203.0.113' ) );

/* ------------------------------------------------------------------------ */
t_section( 'CSV export' );
t_assert( 'Formula cell = escaped', "'=HYPERLINK(\"x\")" === Security::csv_cell( '=HYPERLINK("x")' ) );
t_assert( 'Formula cell + escaped', "'+1+1" === Security::csv_cell( '+1+1' ) );
t_assert( 'Formula cell - escaped', "'-2+3" === Security::csv_cell( '-2+3' ) );
t_assert( 'Formula cell @ escaped', "'@SUM(A1)" === Security::csv_cell( '@SUM(A1)' ) );
t_assert( 'Tab-prefixed cell escaped', "'\tx" === Security::csv_cell( "\tx" ) );
t_assert( 'Normal cell untouched', 'Hello, "World"' === Security::csv_cell( 'Hello, "World"' ) );
$csvlead = t_lead( array( 'name' => '=cmd|calc', 'business_name' => 'Comma, "Quote" Ltd', 'description' => "multi\nline" ) );
Notes::add( $csvlead, 'SECRET-INTERNAL-NOTE' );
ob_start();
( new Csv_Export() )->stream( array( 'ids' => array( $csvlead ), 'view' => 'all' ) );
$csv = ob_get_clean();
$rows = array_map( static fn( $l ) => str_getcsv( $l, ',', '"', '' ), array_filter( preg_split( '/\r?\n(?=(?:[^"]*"[^"]*")*[^"]*$)/', ltrim( $csv, "\xEF\xBB\xBF" ) ) ) );
t_assert( 'CSV has header + 1 row', 2 === count( $rows ), (string) count( $rows ) );
t_assert( 'CSV formula injection neutralised', "'=cmd|calc" === ( $rows[1][1] ?? '' ) );
t_assert( 'CSV quotes/commas round-trip', 'Comma, "Quote" Ltd' === ( $rows[1][4] ?? '' ) );
t_assert( 'CSV excludes internal notes by default', ! str_contains( $csv, 'SECRET-INTERNAL-NOTE' ) );
t_assert( 'CSV never contains IP hash column', ! str_contains( $csv, 'ip_hash' ) );
ob_start();
( new Csv_Export() )->stream( array( 'ids' => array( $csvlead ), 'view' => 'all' ), true );
$csv2 = ob_get_clean();
t_assert( 'CSV includes notes only when requested', str_contains( $csv2, 'SECRET-INTERNAL-NOTE' ) );
ob_start();
( new Csv_Export() )->stream( array( 'search' => $tag, 'status' => 'converted' ) );
$csv3 = ob_get_clean();
t_assert( 'Filtered CSV export row count', 6 === count( array_filter( explode( "\n", trim( $csv3 ) ) ) ) );

/* ------------------------------------------------------------------------ */
t_section( 'Email notifications' );
$mails = array();
$cap   = static function ( $ret, $atts ) use ( &$mails ) {
	$mails[] = $atts;
	return true;
};
add_filter( 'pre_wp_mail', $cap, 5, 2 );
$el = t_lead( array( 'name' => 'Mail <b>Test</b>', 'email' => 'cust@example.test', 'description' => '<script>x</script>Hi' ) );
Notifications::on_form_lead_created( $el );
remove_filter( 'pre_wp_mail', $cap, 5 );
t_assert( 'Admin + customer emails sent', 2 === count( $mails ), (string) count( $mails ) );
$adminmail = $mails[0] ?? array();
$custmail  = $mails[1] ?? array();
t_assert( 'Admin email to notification address', ( $adminmail['to'] ?? '' ) === Settings::get( 'notify_email' ) );
t_assert( 'Admin email contains dashboard link', 1 === preg_match( '/page=wdlm-leads(&amp;|&#038;)action=view(&amp;|&#038;)lead_id=' . $el . '\b/', (string) ( $adminmail['message'] ?? '' ) ) );
t_assert( 'Admin email has Reply-To customer', str_contains( implode( "\n", (array) ( $adminmail['headers'] ?? array() ) ), 'cust@example.test' ) );
t_assert( 'Customer email to customer', 'cust@example.test' === ( $custmail['to'] ?? '' ) );
t_assert( 'Customer email does not contain admin link', ! str_contains( (string) ( $custmail['message'] ?? '' ), 'wp-admin' ) );
t_assert( 'Email subject has no newlines', ! preg_match( '/[\r\n]/', (string) ( $adminmail['subject'] ?? '' ) ) );
update_option( 'wdlm_test_mail_fail', 1 );
$failed = Notifications::send_customer_confirmation( Leads::get( $el ) );
delete_option( 'wdlm_test_mail_fail' );
$log = get_option( Notifications::LOG_OPTION );
t_assert( 'Mail failure handled gracefully (returns false)', false === $failed );
t_assert( 'Mail failure logged without crashing', is_array( $log ) && false === $log[0]['ok'] );
$custom = Settings::all();
update_option( Settings::OPTION, array_merge( (array) get_option( Settings::OPTION, array() ), array( 'admin_notify' => 0, 'customer_notify' => 0 ) ) );
$mails = array();
add_filter( 'pre_wp_mail', $cap, 5, 2 );
Notifications::on_form_lead_created( $el );
remove_filter( 'pre_wp_mail', $cap, 5 );
t_assert( 'Disabled notifications send nothing', 0 === count( $mails ) );
update_option( Settings::OPTION, array_merge( (array) get_option( Settings::OPTION, array() ), array( 'admin_notify' => 1, 'customer_notify' => 1 ) ) );

/* ------------------------------------------------------------------------ */
t_section( 'Follow-up reminders (cron)' );
$rl  = t_lead( array( 'name' => 'Reminder Lead' ) );
$rf  = Followups::create( $rl, wp_date( 'Y-m-d H:i', time() - 60 ), 'Due now', $admin );
$rf2 = Followups::create( $rl, wp_date( 'Y-m-d H:i', time() + 7 * DAY_IN_SECONDS ), 'Next week', $admin );
$mails = array();
add_filter( 'pre_wp_mail', $cap, 5, 2 );
Followups::process_due_reminders();
$first = count( array_filter( $mails, static fn( $m ) => str_contains( $m['subject'], 'Reminder Lead' ) ) );
Followups::process_due_reminders();
$second = count( array_filter( $mails, static fn( $m ) => str_contains( $m['subject'], 'Reminder Lead' ) ) );
remove_filter( 'pre_wp_mail', $cap, 5 );
t_assert( 'Due reminder sent once', 1 === $first, (string) $first );
t_assert( 'Second run does not resend (no duplicates)', 1 === $second, (string) $second );
t_assert( 'Reminder marked as sent', ! empty( Followups::get( $rf )['reminder_sent_at'] ) );
t_assert( 'Future reminder not sent yet', empty( Followups::get( $rf2 )['reminder_sent_at'] ) );
Followups::update( $rf, array( 'due_at' => wp_date( 'Y-m-d H:i', time() + 3 * DAY_IN_SECONDS ) ) );
t_assert( 'Rescheduling re-arms reminder', empty( Followups::get( $rf )['reminder_sent_at'] ) );
t_assert( 'Reminder cron event scheduled', (bool) wp_next_scheduled( 'wdlm_process_reminders' ) );
t_assert( 'Maintenance cron event scheduled', (bool) wp_next_scheduled( 'wdlm_daily_maintenance' ) );

/* ------------------------------------------------------------------------ */
t_section( 'REST API permissions' );
wp_set_current_user( 0 );
$resp = rest_do_request( new WP_REST_Request( 'GET', '/wdlm/v1/leads' ) );
t_assert( 'Anonymous GET /leads denied (401)', 401 === $resp->get_status(), (string) $resp->get_status() );
$resp = rest_do_request( new WP_REST_Request( 'GET', '/wdlm/v1/stats' ) );
t_assert( 'Anonymous GET /stats denied', 401 === $resp->get_status() );
wp_set_current_user( $subscriber );
$resp = rest_do_request( new WP_REST_Request( 'GET', '/wdlm/v1/leads/' . $id ) );
t_assert( 'Subscriber GET lead denied (403)', 403 === $resp->get_status(), (string) $resp->get_status() );
$req = new WP_REST_Request( 'PATCH', '/wdlm/v1/leads/' . $id );
$req->set_body_params( array( 'status' => 'lost' ) );
t_assert( 'Subscriber PATCH denied', 403 === rest_do_request( $req )->get_status() && 'lost' !== Leads::get( $id )['status'] );
t_assert( 'Subscriber DELETE denied', 403 === rest_do_request( new WP_REST_Request( 'DELETE', '/wdlm/v1/leads/' . $id ) )->get_status() && (bool) Leads::get( $id ) );
$req = new WP_REST_Request( 'POST', '/wdlm/v1/leads/' . $id . '/notes' );
$req->set_body_params( array( 'note' => 'sneaky' ) );
t_assert( 'Subscriber cannot add notes', 403 === rest_do_request( $req )->get_status() );
wp_set_current_user( $admin );
$resp = rest_do_request( new WP_REST_Request( 'GET', '/wdlm/v1/leads/' . $id ) );
t_assert( 'Admin GET lead allowed', 200 === $resp->get_status() );
t_assert( 'REST lead omits ip_hash / submission_hash', ! array_key_exists( 'ip_hash', $resp->get_data() ) && ! array_key_exists( 'submission_hash', $resp->get_data() ) );
$req = new WP_REST_Request( 'PATCH', '/wdlm/v1/leads/' . $id );
$req->set_body_params( array( 'status' => 'qualified' ) );
t_assert( 'Admin PATCH status', 200 === rest_do_request( $req )->get_status() && 'qualified' === Leads::get( $id )['status'] );
$req = new WP_REST_Request( 'PATCH', '/wdlm/v1/leads/' . $id );
$req->set_body_params( array( 'status' => 'pwned' ) );
t_assert( 'Admin PATCH invalid status → 400', 400 === rest_do_request( $req )->get_status() );
$req = new WP_REST_Request( 'PATCH', '/wdlm/v1/leads/' . $id );
$req->set_body_params( array( 'assigned_to' => $subscriber ) );
t_assert( 'Admin PATCH assign to subscriber → 400', 400 === rest_do_request( $req )->get_status() );
t_assert( 'GET missing lead → 404', 404 === rest_do_request( new WP_REST_Request( 'GET', '/wdlm/v1/leads/999999999' ) )->get_status() );
$req = new WP_REST_Request( 'POST', '/wdlm/v1/leads/999999999/notes' );
$req->set_body_params( array( 'note' => 'x' ) );
t_assert( 'Note for missing lead → 404', 404 === rest_do_request( $req )->get_status() );
$editor = get_user_by( 'login', 'manager' );
if ( $editor ) {
	wp_set_current_user( $editor->ID );
	t_assert( 'Editor without plugin cap denied', 403 === rest_do_request( new WP_REST_Request( 'GET', '/wdlm/v1/leads' ) )->get_status() );
	wp_set_current_user( $admin );
}

/* ------------------------------------------------------------------------ */
t_section( 'Settings sanitization' );
$settings = new Settings();
$clean    = $settings->sanitize(
	array(
		'_tab'              => 'display',
		'primary_color'     => 'red;}</style><script>',
		'button_color'      => '#123abc',
		'button_text_color' => '#fff',
		'form_width'        => '99999',
		'border_radius'     => '-5',
	)
);
t_assert( 'Invalid color falls back to default', '#2563eb' === $clean['primary_color'] );
t_assert( 'Valid color kept', '#123abc' === $clean['button_color'] );
t_assert( 'Form width clamped', 1600 === $clean['form_width'] );
t_assert( 'Radius clamped', 0 === $clean['border_radius'] );
$clean = $settings->sanitize(
	array(
		'_tab'           => 'notifications',
		'admin_subject'  => "Hi\r\nBcc: victim@example.test",
		'admin_template' => '<p>ok</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>',
		'notify_email'   => 'not-an-email',
	)
);
t_assert( 'Subject newlines removed (header injection)', ! preg_match( '/[\r\n]/', $clean['admin_subject'] ) );
t_assert( 'Template scripts removed', ! str_contains( $clean['admin_template'], '<script' ) && ! str_contains( $clean['admin_template'], 'javascript:' ) );
t_assert( 'Invalid notify email falls back', is_email( $clean['notify_email'] ) );
t_assert( 'Unchecked checkbox saved as off', 0 === $clean['admin_notify'] );
wp_set_current_user( $subscriber );
$sub = $settings->sanitize( array( '_tab' => 'general', 'business_name' => 'Hacked' ) );
t_assert( 'Subscriber cannot change settings via sanitize', ( $sub['business_name'] ?? '' ) !== 'Hacked' );
wp_set_current_user( $admin );

/* ------------------------------------------------------------------------ */
t_section( 'Privacy' );
$pl = t_lead( array( 'email' => 'privacy.subject@example.test' ) );
$wpdb->update( Database::table( 'leads' ), array( 'ip_hash' => str_repeat( 'b', 64 ), 'created_at' => gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ) ), array( 'id' => $pl ) );
Privacy::purge_ip_hashes();
t_assert( 'Old IP hashes purged', null === Leads::get( $pl )['ip_hash'] );
$export = Privacy::export_personal_data( 'privacy.subject@example.test' );
t_assert( 'Personal data exporter finds lead', 1 === count( $export['data'] ) );
t_assert( 'Exporter excludes internal notes', ! str_contains( wp_json_encode( $export ), 'Internal' ) );
$old = t_lead( array( 'status' => 'lost' ) );
$wpdb->update( Database::table( 'leads' ), array( 'created_at' => gmdate( 'Y-m-d H:i:s', strtotime( '-30 months' ) ) ), array( 'id' => $old ) );
t_assert( 'Retention disabled by default deletes nothing', 0 === Privacy::apply_retention() && (bool) Leads::get( $old ) );
update_option( Settings::OPTION, array_merge( (array) get_option( Settings::OPTION, array() ), array( 'retention_enabled' => 1, 'retention_months' => 24, 'retention_scope' => 'closed' ) ) );
Privacy::apply_retention();
t_assert( 'Retention deletes old closed lead when enabled', null === Leads::get( $old ) );
t_assert( 'Retention keeps recent leads', (bool) Leads::get( $id ) );
update_option( Settings::OPTION, array_merge( (array) get_option( Settings::OPTION, array() ), array( 'retention_enabled' => 0 ) ) );
$erase = Privacy::erase_personal_data( 'privacy.subject@example.test' );
t_assert( 'Personal data eraser removes lead', $erase['items_removed'] && null === Leads::get( $pl ) );

/* ------------------------------------------------------------------------ */
t_section( 'Timezone' );
$tzl = t_lead();
$wpdb->update( Database::table( 'leads' ), array( 'created_at' => '2026-06-01 20:00:00' ), array( 'id' => $tzl ) );
$prev_tz = get_option( 'timezone_string' );
update_option( 'timezone_string', 'Asia/Kolkata' );
t_assert( 'UTC 20:00 shown as 01:30 next day in IST', '2026-06-02 01:30' === Leads::format_date( Leads::get( $tzl )['created_at'], 'Y-m-d H:i' ) );
update_option( 'timezone_string', $prev_tz );

/* ------------------------------------------------------------------------ */
/* v1.1.0: form field builder, styles, migration, block                     */
/* ------------------------------------------------------------------------ */
t_section( 'v1.1 Form field builder: config' );
$wdlm_saved_opt = get_option( Settings::OPTION, array() );
$wdlm_reset     = static function () use ( $wdlm_saved_opt ) {
	Settings::$trusted_write = true;
	update_option( Settings::OPTION, $wdlm_saved_opt );
	Settings::$trusted_write = false;
};
$wdlm_set       = static function ( array $values ) use ( $wdlm_saved_opt ) {
	Settings::$trusted_write = true;
	update_option( Settings::OPTION, array_merge( (array) $wdlm_saved_opt, $values ) );
	Settings::$trusted_write = false;
};
$wdlm_set( array( 'fields' => array(), 'required_fields' => array( 'name', 'email', 'description', 'consent' ) ) );
$cfg = Form_Fields::config();
t_assert( 'Default config has the 8 built-in fields in v1.0 order', array( 'name', 'email', 'phone', 'business', 'service', 'budget', 'description', 'consent' ) === wp_list_pluck( $cfg, 'key' ) );
t_assert( 'Default required fields match v1.0', array( 'name', 'email', 'description', 'consent' ) === Settings::required_fields() );

$settings = new Settings();
$raw      = array(
	array( 'key' => 'description', 'label' => 'Tell us more <b>now</b>', 'enabled' => '1', 'required' => '1', 'width' => 'full' ),
	array( 'key' => 'email', 'label' => 'Your email' ), // Tries to hide + un-require email.
	array( 'key' => 'cf_company_size', 'type' => 'select', 'label' => 'Company size', 'enabled' => '1', 'required' => '1', 'options' => "1-10\n11-50\n11-50\n<script>x</script>51+" ),
	array( 'key' => 'cf_site', 'type' => 'url', 'label' => 'Current website', 'enabled' => '1' ),
	array( 'key' => 'cf_start', 'type' => 'date', 'label' => 'Start date', 'enabled' => '1' ),
	array( 'key' => 'cf_staff', 'type' => 'number', 'label' => 'Staff', 'enabled' => '1' ),
	array( 'key' => 'cf_terms', 'type' => 'checkbox', 'label' => 'I accept the terms', 'enabled' => '1', 'required' => '1' ),
	array( 'key' => 'cf_hidden', 'type' => 'text', 'label' => 'Hidden one', 'required' => '1' ), // Not enabled.
	array( 'key' => 'cf_evil', 'type' => 'javascript', 'label' => 'Bad type', 'enabled' => '1' ),
	array( 'key' => 'BAD KEY!', 'type' => 'text', 'label' => 'Bad key', 'enabled' => '1' ),
	array( 'key' => 'service', 'label' => 'Service', 'enabled' => '1', 'options' => "SEO\nDesign" ),
	array( 'key' => 'name', 'label' => 'Name', 'enabled' => '1', 'required' => '1' ),
	array( 'key' => 'phone', 'label' => 'Phone', 'enabled' => '' ), // Hidden.
);
$clean = $settings->sanitize( array( '_tab' => 'fields', 'fields' => $raw ) );
$keys  = wp_list_pluck( $clean['fields'], 'key' );
t_assert( 'Builder order is saved as submitted', 'description' === $keys[0] && 'email' === $keys[1] && 'cf_company_size' === $keys[2] );
t_assert( 'Label HTML stripped', 'Tell us more now' === $clean['fields'][0]['label'] );
t_assert( 'Email cannot be hidden or optional', $clean['fields'][1]['enabled'] && $clean['fields'][1]['required'] );
t_assert( 'Invalid custom key dropped', ! in_array( 'bad_key', $keys, true ) && ! in_array( 'BAD KEY!', $keys, true ) && count( $keys ) === 12 );
t_assert( 'Unknown custom type falls back to text', 'text' === $clean['fields'][ array_search( 'cf_evil', $keys, true ) ]['type'] );
t_assert( 'Options de-duplicated and stripped of tags', array( '1-10', '11-50', '51+' ) === $clean['fields'][2]['options'] );
t_assert( 'Service options synced to legacy setting', "SEO\nDesign" === $clean['services'] );
t_assert( 'Legacy required_fields derived from builder', in_array( 'description', $clean['required_fields'], true ) && in_array( 'name', $clean['required_fields'], true ) && ! in_array( 'phone', $clean['required_fields'], true ) );
$many = array();
for ( $i = 0; $i < 30; $i++ ) {
	$many[] = array( 'key' => 'cf_f' . $i, 'type' => 'text', 'label' => 'F' . $i, 'enabled' => '1' );
}
$capped = $settings->sanitize( array( '_tab' => 'fields', 'fields' => $many ) );
t_assert( 'Custom fields capped at ' . Form_Fields::MAX_CUSTOM, Form_Fields::MAX_CUSTOM === count( array_filter( $capped['fields'], static fn( $f ) => str_starts_with( $f['key'], 'cf_' ) ) ) );
t_assert( 'Email re-added when missing from submission', in_array( 'email', wp_list_pluck( $capped['fields'], 'key' ), true ) );

// Save the builder config for the next sections.
$wdlm_set( array( 'fields' => $clean['fields'], 'services' => $clean['services'], 'required_fields' => $clean['required_fields'] ) );
$enabled_keys = wp_list_pluck( Form_Fields::enabled(), 'key' );
t_assert( 'Disabled fields excluded from the form', ! in_array( 'phone', $enabled_keys, true ) && ! in_array( 'cf_hidden', $enabled_keys, true ) );
t_assert( 'Missing built-in fields re-appended as hidden', in_array( 'budget', wp_list_pluck( Form_Fields::config(), 'key' ), true ) && ! in_array( 'budget', $enabled_keys, true ) );

t_section( 'v1.1 Form rendering follows builder' );
$html = ( new Shortcode() )->render( array() );
$pos  = static fn( $needle ) => strpos( $html, $needle );
t_assert( 'Fields rendered in builder order', false !== $pos( 'name="description"' ) && $pos( 'name="description"' ) < $pos( 'name="email"' ) && $pos( 'name="email"' ) < $pos( 'name="cf_company_size"' ) );
t_assert( 'Hidden field not rendered', false === $pos( 'name="phone"' ) && false === $pos( 'name="cf_hidden"' ) );
t_assert( 'Custom label rendered and escaped', str_contains( $html, 'Tell us more now' ) && ! str_contains( $html, '<b>now' ) );
t_assert( 'Custom select options rendered', str_contains( $html, '<option value="11-50">' ) );
t_assert( 'Required custom checkbox has required attribute', (bool) preg_match( '/name="cf_terms"[^>]*required/', $html ) );
t_assert( 'Number and date inputs use native types', str_contains( $html, 'type="number"' ) && str_contains( $html, 'type="date"' ) );
t_assert( 'Preset attribute changes colors', str_contains( ( new Shortcode() )->render( array( 'preset' => 'midnight' ) ), '--wdlm-form-bg:#0f172a' ) );
t_assert( 'Unknown preset ignored', str_contains( ( new Shortcode() )->render( array( 'preset' => 'x;}<script>' ) ), '--wdlm-form-bg:#ffffff' ) );
t_assert( 'Extra class attribute sanitized', str_contains( ( new Shortcode() )->render( array( 'class' => 'my-form "><script>' ) ), 'my-form' ) && ! str_contains( ( new Shortcode() )->render( array( 'class' => '"><script>' ) ), '<script>' ) );

t_section( 'v1.1 Server-side validation follows builder' );
$h    = new Form_Handler();
$s    = Settings::all();
$base = array( 'name' => 'Val Test', 'email' => 'val@example.test', 'description' => 'Need help', 'consent' => '1', 'cf_company_size' => '11-50', 'cf_terms' => '1' );
$v    = $h->validate( $base, $s );
t_assert( 'Valid builder submission passes', ! isset( $v['_errors'] ) );
t_assert( 'Custom values collected with label', '11-50' === $v['custom_fields']['cf_company_size']['value'] && 'Company size' === $v['custom_fields']['cf_company_size']['label'] );
$v = $h->validate( array_diff_key( $base, array( 'cf_company_size' => 1 ) ), $s );
t_assert( 'Missing required custom select rejected', isset( $v['_errors']['cf_company_size'] ) );
$v = $h->validate( array_merge( $base, array( 'cf_company_size' => '500+' ) ), $s );
t_assert( 'Option not in list rejected', isset( $v['_errors']['cf_company_size'] ) );
$v = $h->validate( array_diff_key( $base, array( 'cf_terms' => 1 ) ), $s );
t_assert( 'Required custom checkbox enforced', isset( $v['_errors']['cf_terms'] ) );
$v = $h->validate( array_merge( $base, array( 'cf_staff' => '12abc', 'cf_start' => '2026-02-30', 'cf_site' => 'not a url' ) ), $s );
t_assert( 'Number, date and URL validated', isset( $v['_errors']['cf_staff'], $v['_errors']['cf_start'], $v['_errors']['cf_site'] ) );
$v = $h->validate( array_merge( $base, array( 'cf_site' => 'example.com/page', 'cf_start' => '2027-01-15', 'cf_staff' => '12.5' ) ), $s );
t_assert( 'URL without scheme normalized', ! isset( $v['_errors'] ) && 'https://example.com/page' === $v['custom_fields']['cf_site']['value'] );
$v = $h->validate( array_merge( $base, array( 'phone' => '+1 555 0100', 'cf_hidden' => 'sneaky' ) ), $s );
t_assert( 'Hidden fields ignored even if posted', '' === $v['phone'] && ! isset( $v['custom_fields']['cf_hidden'] ) );
$v = $h->validate( array_merge( $base, array( 'name' => '' ) ), $s );
t_assert( 'Required built-in field (name) still enforced', isset( $v['_errors']['name'] ) );
$v = $h->validate( array_merge( $base, array( 'description' => '' ) ), $s );
t_assert( 'Builder-required description enforced', isset( $v['_errors']['description'] ) );
$v = $h->validate( array_merge( $base, array( 'cf_unknown' => 'x', 'cf_company_size' => array( 'a' ) ) ), $s );
t_assert( 'Array values and unknown keys rejected/ignored', isset( $v['_errors']['cf_company_size'] ) && ! isset( $v['custom_fields']['cf_unknown'] ) );

t_section( 'v1.1 Custom field storage and output' );
$v   = $h->validate( array_merge( $base, array( 'cf_site' => 'https://example.com/?q=<script>' ) ), $s );
$cid = Leads::create(
	array(
		'name'          => $v['name'],
		'email'         => $v['email'],
		'description'   => $v['description'],
		'source'        => 'website_form',
		'custom_fields' => array_merge( $v['custom_fields'], array( 'cf_x' => array( 'label' => '<img src=x onerror=1>', 'type' => 'text', 'value' => '<b>bold</b>' ) ) ),
	)
);
$wdlm_created[] = $cid;
$lead = Leads::get( $cid );
$cf   = Leads::custom_fields( $lead );
t_assert( 'Custom fields stored with the lead', isset( $cf['cf_company_size'] ) && '11-50' === $cf['cf_company_size']['value'] );
t_assert( 'Stored custom label/value sanitized', ! str_contains( wp_json_encode( $cf ), '<img' ) && ! str_contains( wp_json_encode( $cf ), '<b>' ) );
$ph = Notifications::placeholders( $lead );
t_assert( '{custom_fields} placeholder lists answers', str_contains( $ph['{custom_fields}'], 'Company size' ) && str_contains( $ph['{custom_fields}'], '11-50' ) );
t_assert( 'Per-field placeholder available', '11-50' === $ph['{cf_company_size}'] );
t_assert( 'Checkbox shown as Yes', 'Yes' === $ph['{cf_terms}'] );
$export = Privacy::export_personal_data( 'val@example.test' );
t_assert( 'Personal data export includes custom answers', str_contains( wp_json_encode( $export ), 'Company size' ) );
ob_start();
( new Csv_Export() )->stream( array( 'search' => 'val@example.test' ) );
$csv = (string) ob_get_clean();
t_assert( 'CSV has a column per custom field', str_contains( $csv, 'Company size' ) && str_contains( $csv, '11-50' ) );
t_assert( 'CSV keeps answers of removed fields under Other Details', str_contains( $csv, 'Other Details' ) );
$old_lead = t_lead();
t_assert( 'Leads without custom fields still work', array() === Leads::custom_fields( Leads::get( $old_lead ) ) );

t_section( 'v1.1 Form style settings' );
$clean = $settings->sanitize(
	array(
		'_tab'          => 'display',
		'form_bg'       => '#ABCDEF',
		'input_text'    => 'red;}body{display:none',
		'button_hover'  => 'url(javascript:alert(1))',
		'font_size'     => '999',
		'form_padding'  => '-4',
		'form_columns'  => '3',
		'button_align'  => 'center',
		'form_shadow'   => 'strong',
		'style_preset'  => '../../evil',
		'show_optional' => 'no',
	)
);
t_assert( 'Valid hex color normalized', '#abcdef' === $clean['form_bg'] );
t_assert( 'CSS injection in colors rejected', '#0f172a' === $clean['input_text'] && '#1d4ed8' === $clean['button_hover'] );
t_assert( 'Numeric style values clamped', 22 === $clean['font_size'] && 0 === $clean['form_padding'] );
t_assert( 'Choice values validated', '2' === $clean['form_columns'] && 'center' === $clean['button_align'] && 'strong' === $clean['form_shadow'] && 'no' === $clean['show_optional'] );
t_assert( 'Unknown preset name stored as custom', 'custom' === $clean['style_preset'] );
$vars = Form_Style::css_vars( array_merge( Settings::all(), array( 'form_bg' => '</style><script>' ) ) );
t_assert( 'CSS variables contain only safe characters', (bool) preg_match( '/^[a-z0-9#:;\-\s]+$/i', $vars ) );
foreach ( Form_Style::presets() as $pk => $preset ) {
	$bad = array_filter( $preset['colors'], static fn( $c ) => ! preg_match( '/^#[0-9a-f]{6}$/', $c ) );
	t_assert( "Preset {$pk} has complete valid colors", ! $bad && count( $preset['colors'] ) === count( Form_Style::colors() ) );
}

t_section( 'v1.1 After-submit options' );
$clean = $settings->sanitize( array( '_tab' => 'form', 'after_submit' => 'redirect', 'redirect_url' => 'javascript:alert(1)' ) );
t_assert( 'javascript: redirect URL rejected', '' === $clean['redirect_url'] );
$clean = $settings->sanitize( array( '_tab' => 'form', 'after_submit' => 'teleport', 'redirect_url' => 'https://example.com/thanks/' ) );
t_assert( 'Unknown after-submit value falls back', 'message' === $clean['after_submit'] && 'https://example.com/thanks/' === $clean['redirect_url'] );
$wdlm_set( array( 'after_submit' => 'redirect', 'redirect_url' => '' ) );
t_assert( 'Redirect without URL falls back to message', str_contains( ( new Shortcode() )->render( array() ), 'data-after="message"' ) );
$wdlm_set( array( 'after_submit' => 'hide' ) );
t_assert( 'Hide-after-submit flag rendered', str_contains( ( new Shortcode() )->render( array() ), 'data-after="hide"' ) );

t_section( 'v1.1 Block editor block' );
$block = WP_Block_Type_Registry::get_instance()->get_registered( 'wpdesigner-lead-manager/lead-form' );
t_assert( 'Lead Form block registered', (bool) $block );
t_assert( 'Block renders the form', $block && str_contains( (string) $block->render( array( 'showTitle' => false, 'preset' => 'forest' ) ), 'wdlm-form-wrap' ) );
t_assert( 'Block attributes respected', $block && ! str_contains( (string) $block->render( array( 'showTitle' => false ) ), 'wdlm-form-title' ) && str_contains( (string) $block->render( array( 'preset' => 'forest' ) ), '#15803d' ) );

t_section( 'v1.1 Upgrade from v1.0 keeps data and look' );
$lead_count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Database::table( 'leads' ) ); // phpcs:ignore
Settings::$trusted_write = true;
update_option( Settings::OPTION, array( 'button_color' => '#ff0000', 'form_title' => 'My saved title' ) );
Settings::$trusted_write = false;
update_option( Database::VERSION_OPTION, '1.0.0' );
Database::maybe_upgrade();
$after = get_option( Settings::OPTION );
t_assert( 'Schema version bumped to ' . WDLM_DB_VERSION, WDLM_DB_VERSION === get_option( Database::VERSION_OPTION ) );
t_assert( 'No leads lost during upgrade', $lead_count === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Database::table( 'leads' ) ) ); // phpcs:ignore
t_assert( 'Saved values untouched by upgrade', 'My saved title' === $after['form_title'] && '#ff0000' === $after['button_color'] );
t_assert( 'v1.0 defaults frozen for upgraded sites', 'WPDesigner' === $after['business_name'] && str_contains( $after['budgets'], '₹' ) && ! str_contains( $after['admin_template'], '{custom_fields}' ) );
t_assert( 'Custom button color keeps its hover color', '#ff0000' === $after['button_hover'] );
t_assert( 'v1.0 corner radii preserved', 6 === $after['input_radius'] && 6 === $after['button_radius'] );
Database::maybe_upgrade();
t_assert( 'Upgrade is idempotent', get_option( Settings::OPTION ) === $after );
delete_option( Settings::OPTION );
t_assert( 'Fresh installs get generic defaults', ! str_contains( (string) Settings::get( 'contact_details' ), 'wpdesigner.in' ) && ! str_contains( (string) Settings::get( 'budgets' ), '₹' ) );
$wdlm_reset();

/* ------------------------------------------------------------------------ */
// Clean up everything this suite created.
foreach ( $wdlm_created as $cid ) {
	Leads::delete( $cid );
}
wp_delete_user( $subscriber );
Stats::flush_cache();

WP_CLI::log( sprintf( "\nRESULT: %d passed, %d failed", $wdlm_results['pass'], $wdlm_results['fail'] ) );
if ( $wdlm_results['fail'] > 0 ) {
	WP_CLI::halt( 1 );
}
