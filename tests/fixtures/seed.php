<?php
/**
 * TEST FIXTURE ONLY (not shipped in the ZIP): seeds sample leads into a local
 * development database for UI and statistics testing.
 * Run: wp eval-file tests/fixtures/seed.php [count]
 */
use WPDesigner\LeadManager\{Leads, Notes, Followups, Database};
global $wpdb;
wp_set_current_user( 1 );
$n        = isset( $args[0] ) ? (int) $args[0] : 60;
$names    = array( 'Aarav Shah', 'Priya Nair', 'Rohan Mehta', 'Sneha Kulkarni', 'Vikram Rao', 'Ananya Iyer', 'Karan Patel', 'Meera Joshi', 'Arjun Desai', 'Isha Gupta' );
$services = array( 'Website Design', 'WordPress Development', 'E-commerce Website', 'Website Redesign', 'SEO Services', 'Website Maintenance' );
$sources  = array_keys( Leads::sources() );
$statuses = array_keys( Leads::statuses() );
$prios    = array_keys( Leads::priorities() );
mt_srand( 42 );
for ( $i = 0; $i < $n; $i++ ) {
	$name = $names[ $i % 10 ];
	$id   = Leads::create( array(
		'name' => $name, 'email' => strtolower( str_replace( ' ', '.', $name ) ) . $i . '@example.test',
		'phone' => '+91 98' . mt_rand( 10000000, 99999999 ), 'business_name' => explode( ' ', $name )[1] . ' Enterprises',
		'service' => $services[ mt_rand( 0, 5 ) ], 'budget' => '₹25,000 – ₹50,000',
		'description' => 'Test fixture lead #' . $i, 'source' => $sources[ mt_rand( 0, count( $sources ) - 1 ) ],
		'status' => $statuses[ mt_rand( 0, 5 ) ], 'priority' => $prios[ mt_rand( 0, 3 ) ], 'consent' => 1,
	) );
	$days = mt_rand( 0, 360 );
	$wpdb->update( Database::table( 'leads' ), array( 'created_at' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS - mt_rand( 0, 80000 ) ) ), array( 'id' => $id ) );
	if ( 0 === $i % 7 ) { Notes::add( $id, 'Fixture note for lead ' . $i ); }
	if ( 0 === $i % 9 ) { Followups::create( $id, wp_date( 'Y-m-d H:i', time() + mt_rand( -5, 10 ) * DAY_IN_SECONDS ), 'Fixture follow-up' ); }
}
\WPDesigner\LeadManager\Stats::flush_cache();
echo "Seeded {$n} leads\n";
