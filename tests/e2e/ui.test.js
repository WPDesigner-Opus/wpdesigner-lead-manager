/**
 * Browser (Playwright/Chromium) tests of the admin UI and frontend form on a
 * DEVELOPMENT site, including desktop, tablet and phone viewports.
 *
 * Usage: node tests/e2e/ui.test.js http://localhost:8080 /path/to/screenshots
 */
const { chromium, devices } = require( 'playwright' );
const base = process.argv[ 2 ] || 'http://localhost:8080';
const shots = process.argv[ 3 ] || '/tmp';
let pass = 0, fail = 0;
const errors = [];
function check( name, cond, detail ) {
	if ( cond ) { pass++; console.log( 'PASS  ' + name ); } else { fail++; console.log( 'FAIL  ' + name + ( detail ? '  -- ' + detail : '' ) ); }
}
function watch( page ) {
	page.on( 'pageerror', ( e ) => errors.push( page.url() + ' ' + e.message ) );
	page.on( 'console', ( m ) => { if ( m.type() === 'error' && ! /gravatar|ERR_TUNNEL|ERR_CONNECTION|Failed to load resource/.test( m.text() ) ) { errors.push( page.url() + ' ' + m.text() ); } } );
	page.on( 'dialog', ( d ) => d.accept() ); // Accept confirmation dialogs.
}
async function login( page ) {
	await page.goto( base + '/wp-login.php' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', 'admin' );
	await Promise.all( [ page.waitForNavigation(), page.click( '#wp-submit' ) ] );
}
async function noHScroll( page ) {
	return page.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth + 1 );
}

( async () => {
	const uniq = Date.now().toString( 36 );
	const browser = await chromium.launch();

	/* ---------------- Desktop admin ---------------- */
	const ctx = await browser.newContext( { viewport: { width: 1440, height: 900 } } );
	const page = await ctx.newPage();
	watch( page );
	await login( page );

	// Admin CSS/JS scoped to plugin pages only.
	await page.goto( base + '/wp-admin/index.php' );
	const leaked = await page.evaluate( () => !! document.querySelector( 'link[href*="wpdesigner-lead-manager"], script[src*="wpdesigner-lead-manager"]' ) );
	check( 'Plugin assets not loaded on core admin pages', ! leaked );

	// Quick add from dashboard.
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-dashboard' );
	check( 'Dashboard renders stat widgets', ( await page.locator( '.wdlm-stat' ).count() ) === 10 );
	check( 'Dashboard growth chart drawn', ( await page.locator( '[data-wdlm-chart="growth"] svg, [data-wdlm-chart="growth"] .wdlm-chart-empty' ).count() ) === 1 );
	const before = await page.locator( '[data-wdlm-stat="last_12m"]' ).innerText();
	await page.selectOption( '#wdlm-range', '7d' );
	await page.waitForResponse( ( r ) => r.url().includes( '/wdlm/v1/stats' ) );
	await page.waitForTimeout( 200 );
	check( 'Date filter refreshes via REST (URL updated)', page.url().includes( 'range=7d' ) );
	check( 'Growth chart shows 7 days after filter', ( await page.locator( '[data-wdlm-chart="growth"] svg circle' ).count() ) === 7 || ( await page.locator( '[data-wdlm-chart="growth"] .wdlm-chart-empty' ).count() ) === 1 );
	await page.selectOption( '#wdlm-range', 'custom' );
	check( 'Custom range shows date inputs', await page.locator( '#wdlm-from' ).isVisible() );

	await page.click( '[data-wdlm-modal-open="wdlm-quick-add"]' );
	check( 'Quick Add modal opens', await page.locator( '#wdlm-quick-add' ).isVisible() );
	await page.fill( '#wdlm-qa-name', 'UI Lead ' + uniq );
	await page.fill( '#wdlm-qa-email', 'ui.' + uniq + '@example.test' );
	await page.selectOption( '#wdlm-qa-service', { index: 1 } );
	await Promise.all( [ page.waitForNavigation(), page.click( '#wdlm-quick-add [type="submit"]' ) ] );
	check( 'Quick add redirects to lead details', page.url().includes( 'action=view' ) );
	const leadUrl = page.url();
	const after12 = await ( async () => { await page.goto( base + '/wp-admin/admin.php?page=wdlm-dashboard' ); return page.locator( '[data-wdlm-stat="last_12m"]' ).innerText(); } )();
	check( 'Dashboard count increases after new lead (no hardcoded stats)', parseInt( after12.replace( /\D/g, '' ), 10 ) === parseInt( before.replace( /\D/g, '' ), 10 ) + 1, before + ' -> ' + after12 );

	// Lead details interactions.
	await page.goto( leadUrl );
	await page.selectOption( '#wdlm-q-status', 'qualified' );
	await page.waitForResponse( ( r ) => r.url().includes( '/activities' ) );
	await page.waitForTimeout( 200 );
	check( 'Quick status update adds timeline entry', ( await page.locator( '[data-wdlm-activities] li' ).first().innerText() ).includes( 'Qualified' ) );
	await page.selectOption( '#wdlm-q-priority', 'urgent' );
	await page.waitForResponse( ( r ) => r.url().includes( '/activities' ) );
	await page.fill( '#wdlm-note', 'UI note <b>bold?</b> ' + uniq );
	await page.click( '[data-wdlm-note-form] button' );
	await page.waitForResponse( ( r ) => r.url().includes( '/notes' ) && r.request().method() === 'GET' );
	await page.waitForTimeout( 200 );
	const noteText = await page.locator( '[data-wdlm-notes] li' ).first().innerText();
	check( 'Internal note added and shown as text', noteText.includes( 'UI note bold? ' + uniq ) || noteText.includes( 'UI note <b>bold?</b>' ) );
	check( 'Note markup not rendered as HTML', ( await page.locator( '[data-wdlm-notes] li b' ).count() ) === 0 );
	await page.fill( '#wdlm-f-desc', 'Send proposal ' + uniq );
	await page.click( '[data-wdlm-followup-form] [type="submit"]' );
	await page.waitForResponse( ( r ) => r.url().includes( '/followups' ) && r.request().method() === 'GET' );
	await page.waitForTimeout( 200 );
	check( 'Follow-up scheduled from details page', ( await page.locator( '[data-wdlm-followups] li' ).first().innerText() ).includes( 'Send proposal ' + uniq ) );
	await page.click( '[data-wdlm-followups] [data-status="completed"]' );
	await page.waitForResponse( ( r ) => r.url().includes( '/followups' ) && r.request().method() === 'GET' );
	await page.waitForTimeout( 200 );
	check( 'Follow-up marked completed', ( await page.locator( '[data-wdlm-followups] li' ).first().innerText() ).includes( 'Completed' ) );
	await page.reload();
	check( 'Changes persisted after reload', ( await page.locator( '#wdlm-q-status' ).inputValue() ) === 'qualified' && ( await page.locator( '#wdlm-q-priority' ).inputValue() ) === 'urgent' );
	await page.screenshot( { path: shots + '/lead-details.png', fullPage: true } );

	// Edit via form.
	await page.goto( leadUrl.replace( 'action=view', 'action=edit' ) );
	await page.fill( '#wdlm-phone', '+91 90000 12345' );
	await page.fill( '#wdlm-email', 'broken' );
	await Promise.all( [ page.waitForNavigation(), page.click( '.wdlm-lead-form [type="submit"]' ) ] );
	check( 'Edit form shows server-side validation error', ( await page.locator( '.wdlm-alert-error' ).count() ) === 1 );
	await page.fill( '#wdlm-email', 'ui.' + uniq + '@example.test' );
	await page.fill( '#wdlm-phone', '+91 90000 12345' );
	await Promise.all( [ page.waitForNavigation(), page.click( '.wdlm-lead-form [type="submit"]' ) ] );
	check( 'Edit form saves and redirects with notice', page.url().includes( 'wdlm_notice=updated' ) && ( await page.content() ).includes( '+91 90000 12345' ) );

	// Leads list: search, filter, sort, pagination, inline status, bulk.
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-leads' );
	const rowsPerPage = await page.locator( 'tbody tr' ).count();
	check( 'Leads list paginated (≤ per-page rows)', rowsPerPage > 0 && rowsPerPage <= 20, String( rowsPerPage ) );
	check( 'Pagination links shown', ( await page.locator( '.wdlm-pagination .page-numbers' ).count() ) > 1 );
	await page.click( '.wdlm-pagination a.page-numbers:not(.next):not(.prev) >> nth=0' );
	check( 'Pagination navigates to page 2', page.url().includes( 'paged=2' ) );
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-leads' );
	await page.fill( '#wdlm-search', 'UI Lead ' + uniq );
	await Promise.all( [ page.waitForNavigation(), page.click( '.wdlm-filters [type="submit"]' ) ] );
	check( 'Search narrows to the lead', ( await page.locator( 'tbody tr' ).count() ) === 1 );
	await page.selectOption( '#wdlm-f-status', 'lost' );
	await Promise.all( [ page.waitForNavigation(), page.click( '.wdlm-filters [type="submit"]' ) ] );
	check( 'Status filter excludes non-matching lead', ( await page.locator( 'tbody tr' ).count() ) === 0 );
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-leads&orderby=name&order=asc' );
	const names = await page.locator( '.wdlm-lead-name' ).allInnerTexts();
	const sorted = [ ...names ].sort( ( a, b ) => a.localeCompare( b, undefined, { sensitivity: 'base' } ) );
	check( 'Sort by customer name ascending', JSON.stringify( names ) === JSON.stringify( sorted ), names.slice( 0, 4 ).join( '|' ) );
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-leads&search=' + encodeURIComponent( 'UI Lead ' + uniq ) );
	await page.selectOption( 'tbody select[data-wdlm-inline="status"]', 'proposal_sent' );
	await page.waitForResponse( ( r ) => r.url().includes( '/wdlm/v1/leads/' ) && r.request().method() === 'PATCH' );
	await page.reload();
	check( 'Inline status change persists', ( await page.locator( 'tbody select[data-wdlm-inline="status"]' ).inputValue() ) === 'proposal_sent' );
	await page.check( 'tbody [data-wdlm-row-cb]' );
	await page.selectOption( '#wdlm-bulk-action', 'archive' );
	await Promise.all( [ page.waitForNavigation(), page.click( '.wdlm-bulkbar [type="submit"]' ) ] );
	check( 'Bulk archive (with confirmation) hides lead from active list', ( await page.locator( 'tbody tr' ).count() ) === 0 );
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-leads&view=archived&search=' + encodeURIComponent( 'UI Lead ' + uniq ) );
	check( 'Archived lead listed in Archived view', ( await page.locator( 'tbody tr' ).count() ) === 1 );
	await page.screenshot( { path: shots + '/leads-desktop.png' } );

	// Follow-ups page.
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-followups' );
	await page.fill( '#wdlm-lead-search', 'UI Lead ' + uniq );
	await page.waitForSelector( '.wdlm-lead-results button' );
	await page.click( '.wdlm-lead-results button' );
	await page.fill( '#wdlm-sf-desc', 'Standalone ' + uniq );
	await Promise.all( [ page.waitForNavigation(), page.click( '[data-wdlm-followup-standalone] [type="submit"]' ) ] );
	check( 'Follow-up scheduled from Follow-ups page with lead search', ( await page.content() ).includes( 'Standalone ' + uniq ) );

	// Settings: change form title, verify on frontend.
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=form' );
	await page.fill( '#wdlm-form_title', 'Get a Quote ' + uniq );
	await Promise.all( [ page.waitForNavigation(), page.click( '#submit' ) ] );
	check( 'Settings saved notice', ( await page.content() ).includes( 'Settings saved' ) );
	check( 'Settings stay on same tab', page.url().includes( 'tab=form' ) );

	// Reports.
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-reports&range=12m' );
	check( 'Reports page renders charts', ( await page.locator( '.wdlm-bars, .wdlm-chart svg' ).count() ) >= 3 );
	await page.screenshot( { path: shots + '/reports.png', fullPage: true } );

	// Delete lead (with confirmation dialog) from details.
	await page.goto( leadUrl );
	await Promise.all( [ page.waitForNavigation(), page.click( '.wdlm-header-actions [data-wdlm-confirm="delete"]' ) ] );
	check( 'Delete lead with confirmation', page.url().includes( 'wdlm_notice=deleted' ) );

	/* ---------------- Frontend form (desktop) ---------------- */
	const front = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	const fp = await front.newPage();
	watch( fp );
	await fp.goto( base + '/contact/' );
	check( 'Configured form title shown on frontend', ( await fp.locator( '.wdlm-form-title' ).innerText() ).includes( 'Get a Quote ' + uniq ) );
	await fp.click( '.wdlm-submit' );
	check( 'Client-side validation shows errors', ( await fp.locator( '[aria-invalid="true"]' ).count() ) >= 3 );
	await fp.fill( '[name="name"]', 'Browser Visitor ' + uniq );
	await fp.fill( '[name="email"]', 'visitor.' + uniq + '@example.test' );
	await fp.selectOption( '[name="service"]', { index: 2 } );
	await fp.fill( '[name="description"]', 'I need a new website ' + uniq );
	await fp.check( '[name="consent"]' );
	await fp.waitForTimeout( 3200 );
	await fp.click( '.wdlm-submit' );
	await fp.waitForSelector( '.wdlm-notice.is-success', { timeout: 10000 } );
	check( 'AJAX submission shows success message', ( await fp.locator( '.wdlm-notice' ).innerText() ).length > 10 );
	check( 'Form reset after success', ( await fp.inputValue( '[name="name"]' ) ) === '' );

	/* ---------------- Mobile & tablet ---------------- */
	const phone = await browser.newContext( { ...devices[ 'iPhone 13' ] } );
	const mp = await phone.newPage();
	watch( mp );
	await mp.goto( base + '/contact/' );
	check( 'Phone: form has no horizontal scroll', await noHScroll( mp ) );
	const btnBox = await mp.locator( '.wdlm-submit' ).boundingBox();
	check( 'Phone: submit button touch-friendly (≥44px)', btnBox && btnBox.height >= 44, JSON.stringify( btnBox ) );
	await mp.screenshot( { path: shots + '/form-phone.png', fullPage: true } );
	await login( mp );
	await mp.goto( base + '/wp-admin/admin.php?page=wdlm-dashboard' );
	check( 'Phone: sidebar hidden as drawer by default', ! ( await mp.locator( '.wdlm-sidebar nav a' ).first().isVisible() ) || ( await mp.evaluate( () => document.querySelector( '.wdlm-sidebar' ).getBoundingClientRect().right <= 0 ) ) );
	await mp.click( '[data-wdlm-drawer-open]' );
	await mp.waitForTimeout( 400 );
	check( 'Phone: drawer opens', await mp.evaluate( () => document.querySelector( '.wdlm-sidebar' ).getBoundingClientRect().left >= 0 ) );
	await mp.screenshot( { path: shots + '/dashboard-phone-drawer.png' } );
	await mp.click( '.wdlm-sidebar-close' );
	const cols = await mp.evaluate( () => getComputedStyle( document.querySelector( '.wdlm-stats' ) ).gridTemplateColumns.split( ' ' ).length );
	check( 'Phone: single-column dashboard', cols === 1, String( cols ) );
	check( 'Phone: dashboard has no horizontal scroll', await noHScroll( mp ) );
	await mp.screenshot( { path: shots + '/dashboard-phone.png', fullPage: true } );
	await mp.goto( base + '/wp-admin/admin.php?page=wdlm-leads' );
	check( 'Phone: lead rows rendered as cards', await mp.evaluate( () => getComputedStyle( document.querySelector( '.wdlm-responsive tbody tr' ) ).display === 'block' ) );
	check( 'Phone: leads list has no horizontal scroll', await noHScroll( mp ) );
	await mp.screenshot( { path: shots + '/leads-phone.png', fullPage: false } );

	const tablet = await browser.newContext( { ...devices[ 'iPad (gen 7)' ] } );
	const tp = await tablet.newPage();
	watch( tp );
	await login( tp );
	await tp.goto( base + '/wp-admin/admin.php?page=wdlm-dashboard' );
	const sw = await tp.evaluate( () => document.querySelector( '.wdlm-sidebar' ).getBoundingClientRect().width );
	check( 'Tablet: sidebar collapsed to icons', sw <= 80, String( sw ) );
	const tcols = await tp.evaluate( () => getComputedStyle( document.querySelector( '.wdlm-stats' ) ).gridTemplateColumns.split( ' ' ).length );
	check( 'Tablet: two-column stat cards', tcols === 2, String( tcols ) );
	await tp.click( '[data-wdlm-collapse]' );
	await tp.waitForTimeout( 200 );
	const sw2 = await tp.evaluate( () => document.querySelector( '.wdlm-sidebar' ).getBoundingClientRect().width );
	check( 'Tablet: sidebar expands on toggle', sw2 > 150, String( sw2 ) );
	await tp.screenshot( { path: shots + '/dashboard-tablet.png', fullPage: false } );

	check( 'No JavaScript errors during UI tests', errors.length === 0, errors.join( ' | ' ) );
	await browser.close();
	console.log( `\nRESULT: ${ pass } passed, ${ fail } failed` );
	process.exit( fail ? 1 : 0 );
} )().catch( ( e ) => { console.error( e ); process.exit( 2 ); } );
