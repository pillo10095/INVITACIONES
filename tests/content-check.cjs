// Text-level verification of what each template actually renders
const { chromium } = require('playwright');

const PAGES = [
  { name: 'clasica', url: 'http://localhost:8000/plantilla-clasica.html?e=demo-boda&t=demo' },
  { name: 'xv', url: 'http://localhost:8000/plantilla-xv.html?e=demo-xv&t=demo' },
  { name: 'clasica-noparam', url: 'http://localhost:8000/plantilla-clasica.html' },
  { name: 'xv-noparam', url: 'http://localhost:8000/plantilla-xv.html' },
];

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 } });
  const page = await ctx.newPage();
  for (const p of PAGES) {
    await page.goto(p.url, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);
    const info = await page.evaluate(() => {
      const txt = (sel) => (document.querySelector(sel) || {}).textContent?.trim().replace(/\s+/g, ' ').slice(0, 90) || null;
      return {
        header: txt('header a, header span'),
        title: txt('h1'),
        subtitle: txt('h1 + *'),
        imgs: [...document.querySelectorAll('main img, section img')].map((i) => i.getAttribute('src')),
        rsvpDeadline: [...document.querySelectorAll('p, span, div')]
          .map((e) => e.textContent)
          .find((t) => t && /confirmar antes|RSVP antes/i.test(t))?.trim().replace(/\s+/g, ' ').slice(0, 120) || null,
        dateLine: [...document.querySelectorAll('p, div, span')]
          .map((e) => e.textContent)
          .find((t) => t && /Sábado|SÁBADO/i.test(t) && /\d{4}/.test(t))?.trim().replace(/\s+/g, ' ').slice(0, 80) || null,
        rsvpRadios: [...document.querySelectorAll('input[type=radio]')].map((r) => ({
          label: r.closest('label')?.textContent?.trim().replace(/\s+/g, ' ').slice(0, 40) || null,
          labelH: r.closest('label') ? Math.round(r.closest('label').getBoundingClientRect().height) : null,
        })),
        descubrir: (() => {
          const a = [...document.querySelectorAll('a')].find((x) => /descubrir/i.test(x.textContent));
          if (!a) return null;
          const r = a.getBoundingClientRect();
          return { h: Math.round(r.height), pad: getComputedStyle(a).padding };
        })(),
      };
    });
    console.log(JSON.stringify({ page: p.name, ...info }, null, 1));
  }
  await browser.close();
})();
