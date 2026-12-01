// December 2026 newsletter banners: PW=<playwright dir> node render-dec-banners.mjs <out folder>
// Transparent PNGs at 1200×600 (2×), so dark-mode email apps show no light corners. Also writes dec-banners-sheet.png.
import { createRequire } from 'node:module';
import fs from 'node:fs'; import path from 'node:path'; import { pathToFileURL, fileURLToPath } from 'node:url';
const require = createRequire(process.env.PW + '/x.cjs');
const { chromium } = require('playwright');
const here = path.dirname(fileURLToPath(import.meta.url));
const THEME = path.resolve(here, '../..');
const OUT = process.argv[2]; fs.mkdirSync(OUT, { recursive: true });
fs.writeFileSync(path.join(here, 'dec-banners.built.html'), fs.readFileSync(path.join(here, 'dec-banners.html'), 'utf8').replaceAll('THEME', pathToFileURL(THEME).href));
const names = { d01: '01-periodic-table', d02: '02-find-santa', d03: '03-one-month-to-go', d04: '04-four-new-reads', d05: '05-a-level-courses', d06: '06-coming-up', d07: '07-big-news-for-schools', d08: '08-mis-dis-mal' };
const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const p = await b.newPage({ viewport: { width: 660, height: 800 }, deviceScaleFactor: 2 });
await p.goto(pathToFileURL(path.join(here, 'dec-banners.built.html')).href, { waitUntil: 'networkidle' });
await p.evaluate(() => document.fonts.ready);
await p.screenshot({ path: path.join(here, 'dec-banners-sheet.png'), fullPage: true });
await p.addStyleTag({ content: 'html,body{background:transparent!important}' });
for (const [id, name] of Object.entries(names)) await p.locator('#' + id).screenshot({ path: path.join(OUT, name + '.png'), omitBackground: true });
await p.addStyleTag({ content: '#cover{clip-path:none}' });
await p.locator('#cover').screenshot({ path: path.join(OUT, '00-website-cover.jpg'), type: 'jpeg', quality: 88 });
await b.close();
fs.rmSync(path.join(here, 'dec-banners.built.html'));
