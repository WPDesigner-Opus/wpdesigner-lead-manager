// Smoke test: logs in, visits every plugin page, reports console/page errors.
// Usage: node tests/e2e/smoke.js [baseUrl] [outDir]
const { chromium } = require('playwright');
const base = process.argv[2] || 'http://localhost:8080';
const out = process.argv[3] || '/tmp';
(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  const errors = [];
  page.on('console', m => { if (m.type() === 'error') errors.push(`[console] ${page.url()} ${m.text()}`); });
  page.on('pageerror', e => errors.push(`[pageerror] ${page.url()} ${e.message}`));
  await page.goto(base + '/wp-login.php');
  await page.fill('#user_login', 'admin');
  await page.fill('#user_pass', 'admin');
  await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
  const pages = ['wdlm-dashboard', 'wdlm-leads', 'wdlm-add-lead', 'wdlm-followups', 'wdlm-reports', 'wdlm-settings', 'wdlm-help'];
  for (const p of pages) {
    const resp = await page.goto(`${base}/wp-admin/admin.php?page=${p}`);
    const body = await page.content();
    const bad = /Fatal error|Warning:|Notice:|Deprecated:/.test(body);
    console.log(p, resp.status(), bad ? 'PHP-ERROR-IN-OUTPUT' : 'ok');
  }
  await page.goto(`${base}/wp-admin/admin.php?page=wdlm-dashboard`);
  await page.screenshot({ path: out + '/dashboard.png', fullPage: true });
  console.log('errors:', errors.length ? errors.join('\n') : 'none');
  await browser.close();
})();
