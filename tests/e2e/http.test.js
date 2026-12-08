/**
 * HTTP-level tests against a running DEVELOPMENT WordPress site:
 * public AJAX form (validation, honeypot, nonce, timing, rate limit, duplicates),
 * CSRF / nonce enforcement for REST and admin-post, capability checks, CSV export.
 *
 * Usage: node tests/e2e/http.test.js http://localhost:8080 admin admin subscriber sub
 * Requires Playwright (used only for its request context and cookie jar).
 */
const { request } = require( 'playwright' );

const base = process.argv[ 2 ] || 'http://localhost:8080';
const [ adminUser, adminPass, subUser, subPass ] = [ process.argv[ 3 ] || 'admin', process.argv[ 4 ] || 'admin', process.argv[ 5 ] || 'subscriber', process.argv[ 6 ] || 'sub' ];
let pass = 0, fail = 0;
function check( name, cond, detail ) {
	if ( cond ) { pass++; console.log( 'PASS  ' + name ); } else { fail++; console.log( 'FAIL  ' + name + ( detail ? '  -- ' + detail : '' ) ); }
}
const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

async function login( ctx, user, pw ) {
	await ctx.get( base + '/wp-login.php' );
	const r = await ctx.post( base + '/wp-login.php', { form: { log: user, pwd: pw, 'wp-submit': 'Log In', testcookie: '1' }, maxRedirects: 0 } );
	return r.status() === 302;
}

async function formPage( ctx ) {
	const html = await ( await ctx.get( base + '/?pagename=contact' ) ).text();
	const nonce = ( html.match( /name="nonce" value="([^"]+)"/ ) || [] )[ 1 ];
	const ts = ( html.match( /name="ts" value="([^"]+)"/ ) || [] )[ 1 ];
	return { html, nonce, ts };
}

async function submit( ctx, fields, ip ) {
	const form = Object.assign( { action: 'wdlm_submit_lead' }, fields );
	Object.keys( form ).forEach( ( k ) => form[ k ] === undefined && delete form[ k ] );
	const r = await ctx.post( base + '/wp-admin/admin-ajax.php', { form, headers: ip ? { 'X-Test-IP': ip } : {} } );
	let json = null;
	try { json = await r.json(); } catch ( e ) {}
	return { status: r.status(), json };
}

( async () => {
	const uniq = Date.now().toString( 36 );
	const anon = await request.newContext();

	// ---------------- Frontend form ----------------
	const page = await formPage( anon );
	check( 'Form page renders the shortcode form', /class="wdlm-form"/.test( page.html ) && !! page.nonce && !! page.ts );
	check( 'Form assets enqueued on shortcode page', /public\/assets\/js\/form\.js/.test( page.html ) && /public\/assets\/css\/form\.css/.test( page.html ) );
	const home = await ( await anon.get( base + '/' ) ).text();
	check( 'Form assets NOT loaded on pages without the shortcode', ! /public\/assets\/js\/form\.js/.test( home ) );

	await sleep( 3200 ); // Satisfy the minimum fill time.
	const valid = { nonce: page.nonce, ts: page.ts, name: 'HTTP Test ' + uniq, email: 'http.' + uniq + '@example.test', phone: '+91 99999 11111', business: 'Biz', service: 'SEO Services', budget: 'Not sure yet', description: 'HTTP test ' + uniq, consent: '1', page_url: base + '/?pagename=contact', referrer: 'https://www.google.com/search?q=private' };

	let r = await submit( anon, valid );
	check( 'Valid submission succeeds (200)', r.status === 200 && r.json && r.json.success, JSON.stringify( r.json ) );
	check( 'Success response contains no record data', r.json && r.json.data && Object.keys( r.json.data ).join() === 'message', JSON.stringify( r.json && r.json.data ) );

	r = await submit( anon, valid );
	check( 'Duplicate submission not stored twice', r.json && r.json.success && r.json.data.duplicate === true, JSON.stringify( r.json ) );

	r = await submit( anon, Object.assign( {}, valid, { email: 'not-an-email', description: 'x' + uniq } ) );
	check( 'Invalid email rejected (422)', r.status === 422 && r.json && r.json.data.fields.email, JSON.stringify( r.json ) );

	r = await submit( anon, { nonce: page.nonce, ts: page.ts, email: 'missing.' + uniq + '@example.test' } );
	check( 'Missing required fields rejected (422)', r.status === 422 && r.json.data.fields.name && r.json.data.fields.description && r.json.data.fields.consent, JSON.stringify( r.json ) );

	r = await submit( anon, Object.assign( {}, valid, { website: 'http://spam.example', description: 'spam ' + uniq } ) );
	check( 'Honeypot spam gets generic success', r.status === 200 && r.json.success );

	r = await submit( anon, Object.assign( {}, valid, { nonce: undefined, description: 'nononce ' + uniq } ) );
	check( 'Missing nonce rejected (403)', r.status === 403, String( r.status ) );
	r = await submit( anon, Object.assign( {}, valid, { nonce: 'deadbeef00', description: 'badnonce ' + uniq } ) );
	check( 'Invalid nonce rejected (403)', r.status === 403, String( r.status ) );
	r = await submit( anon, Object.assign( {}, valid, { ts: '1700000000.aaaaaaaaaaaaaaaaaaaa', description: 'badts ' + uniq } ) );
	check( 'Forged time token rejected (403)', r.status === 403, String( r.status ) );

	const fresh = await formPage( anon );
	r = await submit( anon, Object.assign( {}, valid, { nonce: fresh.nonce, ts: fresh.ts, description: 'fast ' + uniq } ) );
	check( 'Too-fast (bot-like) submission rejected (429)', r.status === 429, String( r.status ) );

	const tokenResp = await anon.post( base + '/wp-admin/admin-ajax.php', { form: { action: 'wdlm_form_token' } } );
	const tok = await tokenResp.json();
	check( 'Token refresh endpoint returns nonce + ts only', tok.success && Object.keys( tok.data ).sort().join() === 'nonce,ts' );

	const getResp = await anon.get( base + '/wp-admin/admin-ajax.php?action=wdlm_submit_lead' );
	check( 'GET on submit endpoint rejected', getResp.status() >= 400, String( getResp.status() ) );

	// Rate limit: default 5 per 60 min per IP-hash. One valid + one duplicate already consumed (2), plus
	// the invalid ones that passed nonce/timing (2). Keep posting unique valid submissions until 429.
	let limited = false, sent = 0;
	for ( let i = 0; i < 8 && ! limited; i++ ) {
		const rr = await submit( anon, Object.assign( {}, valid, { description: 'rate ' + i + ' ' + uniq } ) );
		sent++;
		if ( rr.status === 429 ) { limited = true; }
	}
	check( 'Rate limiting kicks in (429)', limited, 'sent ' + sent );

	// XSS payload stored safely and rendered escaped in admin.
	// (Use a different visitor via a new context would share IP; rate-limited now, so insert via REST as admin below.)

	// ---------------- Admin / REST / CSRF ----------------
	const admin = await request.newContext();
	check( 'Admin login', await login( admin, adminUser, adminPass ) );
	const dash = await ( await admin.get( base + '/wp-admin/admin.php?page=wdlm-leads' ) ).text();
	const restNonce = ( dash.match( /wdlmAdmin = \{[^;]*?"nonce":"([a-f0-9]+)"/ ) || [] )[ 1 ];
	check( 'REST nonce available on plugin page', !! restNonce );
	check( 'Submitted lead visible in admin list', dash.includes( 'HTTP Test ' + uniq ) );
	check( 'Honeypot submission NOT stored', ! dash.includes( 'spam ' + uniq ) );

	let rr = await admin.get( base + '/wp-json/wdlm/v1/leads' );
	check( 'REST with cookie but WITHOUT nonce is rejected (CSRF)', rr.status() === 401 || rr.status() === 403, String( rr.status() ) );
	rr = await admin.get( base + '/wp-json/wdlm/v1/leads', { headers: { 'X-WP-Nonce': 'bad0nce123' } } );
	check( 'REST with invalid nonce is rejected', rr.status() === 403 || rr.status() === 401, String( rr.status() ) );
	rr = await admin.get( base + '/wp-json/wdlm/v1/leads?search=' + encodeURIComponent( 'HTTP Test ' + uniq ), { headers: { 'X-WP-Nonce': restNonce } } );
	const list = await rr.json();
	check( 'REST list with nonce works', rr.status() === 200 && list.length >= 1 && list.every( ( l ) => l.name === 'HTTP Test ' + uniq ), rr.status() + ' ' + JSON.stringify( list ).slice( 0, 200 ) );
	const leadId = list[ 0 ] && list[ 0 ].id;

	const x = await admin.post( base + '/wp-json/wdlm/v1/leads', { headers: { 'X-WP-Nonce': restNonce }, data: { name: '<script>alert("x")</script>Zed ' + uniq, email: 'zed.' + uniq + '@example.test', description: '<img src=x onerror=alert(1)>' } } );
	const xl = await x.json();
	check( 'Quick-add via REST (201)', x.status() === 201, String( x.status() ) );
	const detail = await ( await admin.get( base + '/wp-admin/admin.php?page=wdlm-leads&action=view&lead_id=' + xl.id ) ).text();
	check( 'XSS payload not rendered as markup in details page', ! /<script>alert\("x"\)<\/script>/.test( detail ) && ! /<img src=x onerror/.test( detail ) );

	rr = await admin.patch( base + '/wp-json/wdlm/v1/leads/' + leadId, { headers: { 'X-WP-Nonce': restNonce }, data: { status: 'proposal_sent', priority: 'high' } } );
	check( 'REST status + priority update', rr.status() === 200 && ( await rr.json() ).status === 'proposal_sent' );
	rr = await admin.post( base + '/wp-json/wdlm/v1/leads/' + leadId + '/notes', { headers: { 'X-WP-Nonce': restNonce }, data: { note: 'Internal ' + uniq } } );
	check( 'REST add internal note', rr.status() === 201 );
	rr = await admin.post( base + '/wp-json/wdlm/v1/leads/' + leadId + '/followups', { headers: { 'X-WP-Nonce': restNonce }, data: { due_at: '2030-01-15T10:30', description: 'Call ' + uniq } } );
	const fu = await rr.json();
	check( 'REST schedule follow-up', rr.status() === 201 && fu.due_local === '2030-01-15T10:30', JSON.stringify( fu ) );
	rr = await admin.get( base + '/wp-json/wdlm/v1/leads/' + leadId + '/activities', { headers: { 'X-WP-Nonce': restNonce } } );
	const acts = await rr.json();
	check( 'Activity timeline records status, priority, note and follow-up', [ 'Status changed', 'Priority changed', 'Internal note added', 'Follow-up scheduled' ].every( ( s ) => acts.some( ( a ) => a.description.indexOf( s ) === 0 ) ) );
	rr = await admin.get( base + '/wp-json/wdlm/v1/stats?range=7d', { headers: { 'X-WP-Nonce': restNonce } } );
	const st = await rr.json();
	check( 'REST stats endpoint', rr.status() === 200 && st.summary && st.growth.length === 7 );

	// Customer must never see internal notes: the public page/form response never includes them.
	const pub = await ( await anon.get( base + '/?pagename=contact' ) ).text();
	check( 'Internal notes not exposed publicly', ! pub.includes( 'Internal ' + uniq ) );
	const anonRest = await anon.get( base + '/wp-json/wdlm/v1/leads/' + leadId + '/notes' );
	check( 'Anonymous REST notes access denied', anonRest.status() === 401, String( anonRest.status() ) );

	// CSV export
	const exportPage = dash.match( /href="([^"]*action=wdlm_export_csv[^"]*scope=all[^"]*)"/ );
	const exportUrl = exportPage && exportPage[ 1 ].replace( /&amp;|&#038;/g, '&' );
	check( 'Export link present', !! exportUrl );
	rr = await admin.get( exportUrl.startsWith( 'http' ) ? exportUrl : base + exportUrl );
	const csv = await rr.text();
	check( 'CSV export: correct headers', /text\/csv/.test( rr.headers()[ 'content-type' ] ) && /attachment; filename="leads-/.test( rr.headers()[ 'content-disposition' ] ) );
	check( 'CSV export contains submitted lead', csv.includes( 'HTTP Test ' + uniq ) );
	check( 'CSV export excludes internal notes', ! csv.includes( 'Internal ' + uniq ) );
	rr = await admin.get( base + '/wp-admin/admin-post.php?action=wdlm_export_csv&scope=all', { maxRedirects: 0 } );
	check( 'CSV export without nonce rejected', rr.status() === 403 || /link you followed has expired|Are you sure/i.test( await rr.text() ), String( rr.status() ) );
	rr = await admin.get( base + '/wp-admin/admin-post.php?action=wdlm_export_csv&scope=all&wdlm_export_nonce=abc123', { maxRedirects: 0 } );
	check( 'CSV export with invalid nonce rejected', rr.status() === 403 || ! /text\/csv/.test( rr.headers()[ 'content-type' ] || '' ) );
	const selUrl = base + '/wp-admin/admin-post.php?action=wdlm_export_csv&scope=selected&ids[]=' + leadId + '&wdlm_export_nonce=' + ( exportUrl.match( /wdlm_export_nonce=([a-f0-9]+)/ ) || [] )[ 1 ];
	const sel = await ( await admin.get( selUrl ) ).text();
	check( 'Export selected leads (1 row + header)', sel.trim().split( /\r?\n/ ).length === 2 && sel.includes( 'HTTP Test ' + uniq ) );

	// Bulk action CSRF: missing nonce
	rr = await admin.post( base + '/wp-admin/admin-post.php', { form: { action: 'wdlm_bulk', bulk_action: 'delete', 'ids[]': String( leadId ) }, maxRedirects: 0 } );
	const still = await admin.get( base + '/wp-json/wdlm/v1/leads/' + leadId, { headers: { 'X-WP-Nonce': restNonce } } );
	check( 'Bulk delete without nonce blocked (CSRF)', still.status() === 200, String( rr.status() ) );
	// Single delete without nonce
	rr = await admin.get( base + '/wp-admin/admin-post.php?action=wdlm_lead_action&do=delete&lead_id=' + leadId, { maxRedirects: 0 } );
	const still2 = await admin.get( base + '/wp-json/wdlm/v1/leads/' + leadId, { headers: { 'X-WP-Nonce': restNonce } } );
	check( 'Single delete without nonce blocked (CSRF)', still2.status() === 200 );
	// Save lead without nonce
	rr = await admin.post( base + '/wp-admin/admin-post.php', { form: { action: 'wdlm_save_lead', lead_id: String( leadId ), name: 'CSRF', email: 'csrf@example.test' }, maxRedirects: 0 } );
	const still3 = await ( await admin.get( base + '/wp-json/wdlm/v1/leads/' + leadId, { headers: { 'X-WP-Nonce': restNonce } } ) ).json();
	check( 'Edit lead without nonce blocked (CSRF)', still3.name !== 'CSRF' );

	// ---------------- Subscriber ----------------
	const sub = await request.newContext();
	check( 'Subscriber login', await login( sub, subUser, subPass ) );
	rr = await sub.get( base + '/wp-admin/admin.php?page=wdlm-leads', { maxRedirects: 0 } );
	const subHtml = await rr.text();
	check( 'Subscriber cannot open leads page', rr.status() === 403 || /not allowed|Sorry/i.test( subHtml ), String( rr.status() ) );
	check( 'Subscriber sees no lead data', ! subHtml.includes( 'HTTP Test ' + uniq ) );
	rr = await sub.get( base + '/wp-admin/admin-post.php?action=wdlm_export_csv&scope=all&wdlm_export_nonce=x' );
	check( 'Subscriber cannot export CSV', rr.status() === 403 && ! /text\/csv/.test( rr.headers()[ 'content-type' ] || '' ), String( rr.status() ) );
	const anonAdmin = await anon.get( base + '/wp-admin/admin.php?page=wdlm-leads', { maxRedirects: 0 } );
	check( 'Anonymous visitor redirected to login', anonAdmin.status() === 302 );

	// Cleanup created leads.
	for ( const id of list.map( ( l ) => l.id ).concat( [ xl.id ] ) ) {
		await admin.delete( base + '/wp-json/wdlm/v1/leads/' + id, { headers: { 'X-WP-Nonce': restNonce } } );
	}

	console.log( `\nRESULT: ${ pass } passed, ${ fail } failed` );
	process.exit( fail ? 1 : 0 );
} )();
