// Renders ig-literacy-in-action-slides.html: each slide as a 1080×1350 PNG and all ten as a swipeable 4:5 PDF for a
// LinkedIn document post. The table's element pictures are inlined from the Core plugin (<!--SVG:cb--> → cb.svg), so
// they take the page's family colours, and /*ELEMENTS*/ becomes the table as [sym, row, col, family] from
// elements.json. node render-literacy-in-action.mjs <out folder> [page.html] (default ig-literacy-in-action-slides.html),
// with PW set to a folder that has Playwright. The built page goes to the system temp folder.
import { createRequire } from 'node:module';
import fs from 'node:fs'; import os from 'node:os'; import path from 'node:path'; import { pathToFileURL, fileURLToPath } from 'node:url';
const { chromium } = createRequire(process.env.PW + '/x.cjs')('playwright');
const here = path.dirname(fileURLToPath(import.meta.url)), THEME = path.resolve(here, '../..');
const PICS = path.join(THEME, 'plugins/aiad-core/assets/images/literacy-table');
const [OUT, PAGE = 'ig-literacy-in-action-slides.html'] = process.argv.slice(2); fs.mkdirSync(OUT, { recursive: true });
const ELEMENTS = JSON.parse(fs.readFileSync(path.join(THEME, 'plugins/aiad-core/data/literacy-table/elements.json'), 'utf8')).elements.map(e => [e.sym, e.row, e.col, e.family]);
const html = fs.readFileSync(path.join(here, PAGE), 'utf8')
  .replace('/*ELEMENTS*/[]', JSON.stringify(ELEMENTS))
  .replaceAll('THEME', pathToFileURL(THEME).href)
  .replace(/<!--SVG:([a-z0-9]+)-->/g, (_, sym) => fs.readFileSync(path.join(PICS, sym + '.svg'), 'utf8').replace(/<!--[\s\S]*?-->/g, ''));
const built = path.join(os.tmpdir(), 'aiad-literacy-in-action.built.html'); fs.writeFileSync(built, html);
const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const p = await b.newPage({ deviceScaleFactor: 2, viewport: { width: 2400, height: 3000 } });
await p.goto(pathToFileURL(built).href, { waitUntil: 'networkidle' }); await p.evaluate(() => document.fonts.ready);
const slides = await p.$$('section.s');
for (let i = 0; i < slides.length; i++) {
  await slides[i].screenshot({ path: path.join(OUT, `slide-${String(i + 1).padStart(2, '0')}.png`) });
}
await p.addStyleTag({ content: '@page { size: 540px 675px; margin: 0 } html, body { width: 540px; margin: 0; padding: 0; display: block; gap: 0; background: #fff } section.s { margin: 0 !important; break-after: page; page-break-after: always } section.s:last-of-type { break-after: auto; page-break-after: auto }' });
await p.pdf({ path: path.join(OUT, PAGE.replace(/^ig-|-slides\.html$/g, '') + '-linkedin.pdf'), width: '540px', height: '675px', printBackground: true, margin: { top: 0, right: 0, bottom: 0, left: 0 } });
await b.close(); console.log(OUT, slides.length, 'slides');
