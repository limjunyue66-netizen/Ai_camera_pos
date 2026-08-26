/**
 * Capture real local UI screenshots into docs/screenshots/
 * Run: npx --yes playwright install chromium && node scripts/capture_screenshots.js
 */
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');

const BASE = 'http://localhost/Ai_scan_pos_system';
const OUT = path.join(__dirname, '..', 'docs', 'screenshots');

async function shot(page, name) {
  const file = path.join(OUT, name);
  await page.screenshot({ path: file, fullPage: false });
  console.log('Saved', file);
}

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({
    viewport: { width: 1440, height: 900 },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();

  // Login page
  await page.goto(BASE + '/login.php', { waitUntil: 'networkidle' });
  await page.waitForTimeout(500);
  await shot(page, 'login.png');

  // Admin dashboard
  await page.fill('#username', 'admin');
  await page.fill('#password', 'admin123');
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForTimeout(800);
  await shot(page, 'dashboard.png');

  // POS page
  await page.goto(BASE + '/pos/index.php', { waitUntil: 'networkidle' });
  await page.waitForTimeout(800);
  await shot(page, 'pos.png');

  // Receipt size page if any recent order exists — optional sales page
  await page.goto(BASE + '/admin/sales.php', { waitUntil: 'networkidle' });
  await page.waitForTimeout(500);
  await shot(page, 'sales.png');

  await browser.close();
  console.log('Done. Real local screenshots captured.');
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
