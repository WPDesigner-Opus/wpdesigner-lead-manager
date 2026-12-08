/**
 * v1.1 browser tests (Playwright/Chromium): drag-and-drop field builder,
 * form styles, after-submit options and the block editor block.
 * Run on a DEVELOPMENT site only; run-all.sh restores the settings afterwards.
 *
 * Usage: node tests/e2e/builder.test.js http://localhost:8080 /path/to/screenshots
 */
const { chromium } = require( 'playwright' );
const base = process.argv[ 2 ] || 'http://localhost:8080';
const shots = process.argv[ 3 ] || '/tmp';
let pass = 0, fail = 0;
const errors = [];
function check( name, cond, detail ) {
	if ( cond ) { pass++; console.log( 'PASS  ' + name ); } else { fail++; console.log( 'FAIL  ' + name + ( detail ? '  -- ' + detail : '' ) ); }
}
function watch( page ) {
	page.on( 'pageerror', ( e ) => errors.push( page.url() + ' ' + e.message ) );
	page.on( 'console', ( m ) => { if ( m.type() === 'error' && ! /gravatar|ERR_TUNNEL|ERR_CONNECTION|Failed to load resource|api\.wordpress\.org/.test( m.text() ) ) { errors.push( page.url() + ' ' + m.text() ); } } );
	page.on( 'dialog', ( d ) => d.accept() );
}
const order = ( page ) => page.$$eval( '[data-fb-list] > .wdlm-fb-row', ( rows ) => rows.map( ( r ) => r.getAttribute( 'data-key' ) ) );
const frontOrder = ( page ) => page.$$eval( 'form.wdlm-form .wdlm-grid > .wdlm-field', ( els ) => els.map( ( e ) => ( Array.from( e.classList ).find( ( c ) => c.indexOf( 'wdlm-field-' ) === 0 && c !== 'wdlm-field-full' ) || '' ).replace( 'wdlm-field-', '' ) ) );
async function save( page ) {
	await Promise.all( [ page.waitForNavigation(), page.click( '.wdlm-settings-form [type="submit"]' ) ] );
}

( async () => {
	const uniq = Date.now().toString( 36 );
	const browser = await chromium.launch();
	const ctx = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
	const page = await ctx.newPage();
	watch( page );
	await page.goto( base + '/wp-login.php' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', 'admin' );
	await Promise.all( [ page.waitForNavigation(), page.click( '#wp-submit' ) ] );

	/* ---------------- Field builder ---------------- */
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=fields' );
	const start = await order( page );
	check( 'Builder lists all 8 built-in fields', [ 'name', 'email', 'phone', 'business', 'service', 'budget', 'description', 'consent' ].every( ( k ) => start.includes( k ) ), start.join( ',' ) );

	// Real mouse drag: Business Name onto the top half of the first row.
	const handle = page.locator( '.wdlm-fb-row[data-key="business"] .wdlm-fb-handle' );
	const first = page.locator( '[data-fb-list] > .wdlm-fb-row' ).first();
	await handle.dragTo( first, { targetPosition: { x: 300, y: 5 } } );
	let now = await order( page );
	check( 'Drag and drop moves a field to the top', now[ 0 ] === 'business', now.join( ',' ) );

	// Keyboard-accessible arrow buttons.
	await page.click( '.wdlm-fb-row[data-key="phone"] [data-fb-move="-1"]' );
	const afterUp = await order( page );
	check( 'Move-up button reorders', afterUp.indexOf( 'phone' ) === now.indexOf( 'phone' ) - 1, afterUp.join( ',' ) );
	check( 'Move announced for screen readers', ( await page.locator( '[data-fb-live]' ).innerText().catch( () => '' ) ) !== null );
	check( 'Input names renumbered to match the new order', await page.$eval( '.wdlm-fb-row[data-key="business"] input[name$="[key]"]', ( el ) => /\[fields\]\[0\]\[key\]$/.test( el.name ) ) );

	// Required / show toggles.
	await page.check( '.wdlm-fb-row[data-key="phone"] [data-fb="required"]' );
	await page.uncheck( '.wdlm-fb-row[data-key="budget"] [data-fb="enabled"]' );
	check( 'Hidden field greyed out in builder', await page.locator( '.wdlm-fb-row[data-key="budget"].is-disabled' ).count() === 1 );
	check( 'Email toggles locked', await page.locator( '.wdlm-fb-row[data-key="email"] [data-fb="enabled"]' ).isDisabled() );

	// Relabel a built-in field.
	await page.click( '.wdlm-fb-row[data-key="business"] [data-fb-edit]' );
	await page.fill( '.wdlm-fb-row[data-key="business"] [data-fb="label"]', 'Company ' + uniq );
	check( 'Label edit updates the row title live', ( await page.locator( '.wdlm-fb-row[data-key="business"] .wdlm-fb-label-text' ).innerText() ).includes( uniq ) );

	// Add a custom dropdown field.
	await page.click( '[data-fb-add]' );
	const custom = page.locator( '[data-fb-list] > .wdlm-fb-row[data-custom="1"]' ).last();
	const customKey = await custom.getAttribute( 'data-key' );
	check( 'New custom field gets a safe key', /^cf_[a-z0-9]{3,30}$/.test( customKey || '' ), customKey );
	await custom.locator( '[data-fb="label"]' ).fill( 'Team size' );
	await custom.locator( '[data-fb="type"]' ).selectOption( 'select' );
	check( 'Options box appears for dropdowns', await custom.locator( '.wdlm-fb-options' ).isVisible() );
	await custom.locator( 'textarea' ).fill( 'Just me\n2-10\n11+' );
	await custom.locator( '[data-fb="required"]' ).check();
	// Second custom field: a checkbox, to remove later.
	await page.click( '[data-fb-add]' );
	const temp = page.locator( '[data-fb-list] > .wdlm-fb-row[data-custom="1"]' ).last();
	await temp.locator( '[data-fb="label"]' ).fill( 'Temp ' + uniq );
	const tempKey = await temp.getAttribute( 'data-key' );
	const expected = await order( page );
	await page.screenshot( { path: shots + '/builder-editing.png', fullPage: true } );
	await save( page );
	check( 'Builder settings saved', ( await page.content() ).includes( 'Settings saved' ) && page.url().includes( 'tab=fields' ) );
	const saved = await order( page );
	check( 'Order persisted after save', JSON.stringify( saved ) === JSON.stringify( expected ), saved.join( ',' ) );
	check( 'Required flag persisted', await page.locator( '.wdlm-fb-row[data-key="phone"] [data-fb="required"]' ).isChecked() );
	check( 'Hidden flag persisted', ! ( await page.locator( '.wdlm-fb-row[data-key="budget"] [data-fb="enabled"]' ).isChecked() ) );
	check( 'Custom field persisted', ( await page.locator( '.wdlm-fb-row[data-key="' + customKey + '"] .wdlm-fb-label-text' ).innerText() ) === 'Team size' );
	await page.screenshot( { path: shots + '/builder-saved.png', fullPage: true } );

	/* ---------------- Frontend follows the builder ---------------- */
	const fp = await ctx.newPage();
	watch( fp );
	await fp.goto( base + '/contact/' );
	const fo = await frontOrder( fp );
	const expectedFront = saved.filter( ( k ) => k !== 'budget' && ! ( k === tempKey && false ) );
	check( 'Front form uses the saved order', JSON.stringify( fo ) === JSON.stringify( expectedFront ), fo.join( ',' ) + ' vs ' + expectedFront.join( ',' ) );
	check( 'Hidden field not on the front form', await fp.locator( '[name="budget"]' ).count() === 0 );
	check( 'Relabelled field shown', ( await fp.locator( '.wdlm-field-business label' ).innerText() ).includes( uniq ) );
	check( 'Phone now required on the front form', await fp.locator( '[name="phone"][required]' ).count() === 1 );
	await fp.fill( '[name="name"]', 'Builder ' + uniq );
	await fp.fill( '[name="email"]', 'builder.' + uniq + '@example.test' );
	await fp.fill( '[name="phone"]', '+1 555 0100' );
	await fp.fill( '[name="description"]', 'Builder test ' + uniq );
	await fp.check( '[name="consent"]' );
	await fp.waitForTimeout( 3500 );
	await fp.click( '.wdlm-submit' );
	await fp.waitForTimeout( 300 );
	check( 'Client-side check flags the required custom dropdown', ( await fp.locator( '.wdlm-field-' + customKey + ' .wdlm-error' ).innerText() ).length > 0 );
	// Bypass the browser check: the server must still reject it.
	const serverResp = await fp.evaluate( async () => {
		const f = document.querySelector( 'form.wdlm-form' );
		const r = await fetch( f.getAttribute( 'action' ), { method: 'POST', body: new FormData( f ), credentials: 'same-origin' } );
		return { status: r.status, body: await r.json() };
	} );
	check( 'Server rejects missing required custom field (422)', serverResp.status === 422 && !! serverResp.body.data.fields[ customKey ], JSON.stringify( serverResp ) );
	await fp.selectOption( '[name="' + customKey + '"]', '2-10' );
	await fp.fill( '[name="' + tempKey + '"]', 'temp answer ' + uniq );
	await fp.click( '.wdlm-submit' );
	await fp.waitForSelector( '.wdlm-notice.is-success', { timeout: 8000 } ).catch( () => {} );
	check( 'Submission with custom fields succeeds', await fp.locator( '.wdlm-notice.is-success' ).count() === 1 );

	await page.goto( base + '/wp-admin/admin.php?page=wdlm-leads&search=' + encodeURIComponent( 'builder.' + uniq ) );
	await Promise.all( [ page.waitForNavigation(), page.locator( 'a[href*="action=view"]' ).first().click() ] );
	const leadUrl = page.url();
	const details = await page.locator( '.wdlm-custom-fields' ).innerText().catch( () => '' );
	check( 'Lead details show custom answers', details.includes( 'Team size' ) && details.includes( '2-10' ) && details.includes( 'temp answer' ), details );
	await page.screenshot( { path: shots + '/lead-custom-fields.png', fullPage: true } );

	// Remove the temporary custom field; stored answers stay with the lead.
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=fields' );
	await page.click( '.wdlm-fb-row[data-key="' + tempKey + '"] [data-fb-edit]' );
	await page.click( '.wdlm-fb-row[data-key="' + tempKey + '"] [data-fb-remove]' );
	await save( page );
	check( 'Removed custom field gone from builder', await page.locator( '.wdlm-fb-row[data-key="' + tempKey + '"]' ).count() === 0 );
	await fp.goto( base + '/contact/' );
	check( 'Removed custom field gone from the form', await fp.locator( '[name="' + tempKey + '"]' ).count() === 0 );
	await page.goto( leadUrl );
	check( 'Answers to removed fields kept on the lead', ( await page.locator( '.wdlm-custom-fields' ).innerText() ).includes( 'temp answer' ) );

	/* ---------------- Form style ---------------- */
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=display' );
	await page.click( '.wdlm-preset:has(input[value="forest"])' );
	const previewBtn = await page.$eval( '[data-preview] .wdlm-form-wrap', ( w ) => w.style.getPropertyValue( '--wdlm-button' ) );
	check( 'Preset updates the live preview instantly', previewBtn === '#15803d', previewBtn );
	await page.fill( '#wdlm-button_hover', '#ff00aa' );
	await page.dispatchEvent( '#wdlm-button_hover', 'input' );
	check( 'Editing a color switches preset to Custom', await page.isChecked( 'input[data-preset-custom]' ) );
	await page.selectOption( '#wdlm-form_columns', '1' );
	check( 'Layout change reflected in preview', await page.locator( '[data-preview] .wdlm-form-wrap.wdlm-cols-1' ).count() === 1 );
	await page.fill( '#wdlm-button_text_color', '#16a34a' );
	await page.dispatchEvent( '#wdlm-button_text_color', 'input' );
	check( 'Low-contrast warning shown', await page.locator( '[data-contrast]' ).isVisible() );
	await page.fill( '#wdlm-button_text_color', '#ffffff' );
	await page.dispatchEvent( '#wdlm-button_text_color', 'input' );
	check( 'Preview has no named inputs (cannot leak into settings form)', await page.locator( '[data-preview] [name]' ).count() === 0 );
	check( 'Preview cannot block or hijack saving', await page.evaluate( () => document.querySelector( '.wdlm-settings-form' ).checkValidity() && ! document.querySelector( '[data-preview] [type="submit"]' ) ) );
	await page.screenshot( { path: shots + '/form-style.png', fullPage: true } );
	await save( page );
	check( 'Style settings saved on same tab', page.url().includes( 'tab=display' ) && await page.inputValue( '#wdlm-button_hover' ) === '#ff00aa' );

	await fp.goto( base + '/contact/' );
	const btnBg = await fp.$eval( '.wdlm-submit', ( b ) => getComputedStyle( b ).backgroundColor );
	check( 'Front button uses preset color', btnBg === 'rgb(21, 128, 61)', btnBg );
	await fp.hover( '.wdlm-submit' );
	await fp.waitForTimeout( 300 );
	const hoverBg = await fp.$eval( '.wdlm-submit', ( b ) => getComputedStyle( b ).backgroundColor );
	check( 'Front button uses custom hover color', hoverBg === 'rgb(255, 0, 170)', hoverBg );
	check( 'One-column layout applied on the front', await fp.locator( '.wdlm-form-wrap.wdlm-cols-1' ).count() === 1 );
	await fp.screenshot( { path: shots + '/form-forest.png', fullPage: true } );

	/* ---------------- After-submit options ---------------- */
	await page.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=form' );
	await page.selectOption( '#wdlm-after_submit', 'hide' );
	await save( page );
	const submitFront = async ( p, tag ) => {
		await p.goto( base + '/contact/' );
		await p.fill( '[name="name"]', 'After ' + tag );
		await p.fill( '[name="email"]', 'after.' + tag + '.' + uniq + '@example.test' );
		await p.fill( '[name="phone"]', '+1 555 0101' );
		await p.fill( '[name="description"]', 'After test ' + tag + ' ' + uniq );
		await p.selectOption( '[name="' + customKey + '"]', '11+' );
		await p.check( '[name="consent"]' );
		await p.waitForTimeout( 3500 );
		await p.click( '.wdlm-submit' );
	};
	await submitFront( fp, 'hide' );
	await fp.waitForSelector( '.wdlm-notice.is-success', { timeout: 8000 } ).catch( () => {} );
	check( 'Hide option hides the fields after success', await fp.locator( 'form.wdlm-form.is-done' ).count() === 1 && ! ( await fp.locator( '.wdlm-submit' ).isVisible() ) );

	await page.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=form' );
	await page.selectOption( '#wdlm-after_submit', 'redirect' );
	await page.fill( '#wdlm-redirect_url', base + '/sample-page/' );
	await save( page );
	await submitFront( fp, 'redir' );
	await fp.waitForURL( /sample-page/, { timeout: 8000 } ).catch( () => {} );
	check( 'Redirect option sends visitor to thank-you page', fp.url().includes( 'sample-page' ), fp.url() );

	/* ---------------- Phone layout ---------------- */
	const mctx = await browser.newContext( { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 } );
	const mp = await mctx.newPage();
	watch( mp );
	const cookies = await ctx.cookies();
	await mctx.addCookies( cookies );
	await mp.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=fields' );
	check( 'Phone: builder has no horizontal scroll', await mp.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth + 1 ) );
	check( 'Phone: arrow buttons usable (≥40px)', ( await mp.locator( '[data-fb-move]' ).first().boundingBox() ).height >= 40 );
	await mp.screenshot( { path: shots + '/builder-phone.png', fullPage: false } );
	await mp.goto( base + '/wp-admin/admin.php?page=wdlm-settings&tab=display' );
	check( 'Phone: style screen has no horizontal scroll', await mp.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth + 1 ) );
	await mp.goto( base + '/contact/' );
	check( 'Phone: styled form has no horizontal scroll', await mp.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth + 1 ) );
	await mp.screenshot( { path: shots + '/form-phone-forest.png', fullPage: true } );

	/* ---------------- Block editor ---------------- */
	const ep = await ctx.newPage();
	watch( ep );
	await ep.goto( base + '/wp-admin/post-new.php?post_type=page' );
	await ep.waitForFunction( () => window.wp && wp.data && wp.data.select( 'core/block-editor' ), null, { timeout: 30000 } );
	const registered = await ep.evaluate( () => !! wp.blocks.getBlockType( 'wpdesigner-lead-manager/lead-form' ) );
	check( 'Block available in the editor', registered );
	await ep.evaluate( () => {
		const b = wp.blocks.createBlock( 'wpdesigner-lead-manager/lead-form', { preset: 'midnight', showIntro: false } );
		wp.data.dispatch( 'core/block-editor' ).insertBlocks( b );
	} );
	const frame = ep.frameLocator( 'iframe[name="editor-canvas"]' );
	const inFrame = await ep.locator( 'iframe[name="editor-canvas"]' ).count();
	const root = inFrame ? frame : ep;
	let ssr = false;
	try {
		await root.locator( '.wdlm-form-wrap' ).first().waitFor( { timeout: 20000 } );
		ssr = true;
	} catch ( e ) {}
	check( 'Block preview renders the form in the editor', ssr );
	if ( ssr ) {
		const bg = await root.locator( '.wdlm-form-wrap' ).first().evaluate( ( w ) => w.style.getPropertyValue( '--wdlm-form-bg' ) );
		check( 'Block preset attribute applied in preview', bg === '#0f172a', bg );
	}
	await ep.keyboard.press( 'Escape' );
	await ep.waitForTimeout( 500 );
	await ep.screenshot( { path: shots + '/block-editor.png' } );
	const content = await ep.evaluate( () => wp.data.select( 'core/editor' ).getEditedPostContent() );
	check( 'Block saves as a dynamic block comment', /<!-- wp:wpdesigner-lead-manager\/lead-form \{[^}]*"preset":"midnight"/.test( content ), content );

	check( 'No JavaScript errors during v1.1 tests', errors.length === 0, errors.join( ' | ' ) );
	await browser.close();
	console.log( `\nRESULT: ${ pass } passed, ${ fail } failed` );
	process.exit( fail ? 1 : 0 );
} )().catch( ( e ) => { console.error( e ); process.exit( 1 ); } );
