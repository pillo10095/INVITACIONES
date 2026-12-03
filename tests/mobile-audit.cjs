// Mobile audit: scroll-through screenshots + overflow + tap target checks
const { chromium } = require('playwright');

const VIEWPORTS = [
  { name: 'iphone-se', width: 375, height: 667 },
  { name: 'iphone-14', width: 390, height: 844 },
];

const PAGES = [
  { name: 'clasica', url: 'http://localhost:8000/plantilla-clasica.html?e=demo-boda&t=demo' },
  { name: 'xv', url: 'http://localhost:8000/plantilla-xv.html?e=demo-xv&t=demo' },
];

(async () => {
  const browser = await chromium.launch();
  for (const vp of VIEWPORTS) {
    for (const p of PAGES) {
      const ctx = await browser.newContext({ viewport: { width: vp.width, height: vp.height } });
      const page = await ctx.newPage();
      const errors = [];
      page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
      page.on('pageerror', (e) => errors.push(String(e)));
      await page.goto(p.url, { waitUntil: 'networkidle' });
      await page.waitForTimeout(1200);

      // Horizontal overflow check
      const overflow = await page.evaluate(() => ({
        scrollW: document.documentElement.scrollWidth,
        clientW: document.documentElement.clientWidth,
        offenders: [...document.querySelectorAll('*')]
          .filter((el) => el.getBoundingClientRect().right > document.documentElement.clientWidth + 1)
          .slice(0, 8)
          .map((el) => `${el.tagName}.${(el.className && el.className.toString ? el.className.toString() : '').slice(0, 60)}`),
      }));

      // Scroll through the whole page to trigger reveals
      const height = await page.evaluate(() => document.body.scrollHeight);
      for (let y = 0; y < height; y += Math.floor(vp.height * 0.7)) {
        await page.evaluate((yy) => window.scrollTo(0, yy), y);
        await page.waitForTimeout(220);
      }
      await page.waitForTimeout(600);

      // Still-hidden reveal elements?
      const hidden = await page.evaluate(() =>
        [...document.querySelectorAll('.reveal')].filter((el) => !el.classList.contains('is-visible')).length);

      // Tap targets: interactive elements smaller than 40px tall
      const smallTargets = await page.evaluate(() =>
        [...document.querySelectorAll('a, button, input, select, textarea')]
          .filter((el) => { const r = el.getBoundingClientRect(); return r.height > 0 && r.height < 40; })
          .map((el) => `${el.tagName}[${(el.textContent || el.type || '').trim().slice(0, 24)}] ${Math.round(el.getBoundingClientRect().height)}px`)
          .slice(0, 10));

      // Screenshot the full page AFTER reveals
      await page.evaluate(() => window.scrollTo(0, 0));
      await page.waitForTimeout(400);
      await page.screenshot({ path: `tests/shots/audit-${p.name}-${vp.name}.png`, fullPage: true });

      console.log(JSON.stringify({ page: p.name, viewport: vp.name, overflow, hiddenReveals: hidden, smallTargets, consoleErrors: errors }, null, 1));
      await ctx.close();
    }
  }
  await browser.close();
})();
