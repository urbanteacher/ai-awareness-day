// Find Santa LinkedIn card: PW=<playwright dir> [CHROME=<chrome>] node render-santa-linkedin.mjs <out folder> <day>
// Renders find-santa-linkedin.html with that day's riddle from santa.json to santa-day<N>-linkedin-1200x1200.png.
import { createRequire } from 'node:module';
import fs from 'node:fs'; import path from 'node:path'; import { pathToFileURL, fileURLToPath } from 'node:url';
const { chromium } = createRequire(process.env.PW + '/x.cjs')('playwright');
const here = path.dirname(fileURLToPath(import.meta.url)), THEME = path.resolve(here, '../..');
const [OUT, DAY = '1'] = process.argv.slice(2); fs.mkdirSync(OUT, { recursive: true });
const d = JSON.parse(fs.readFileSync(path.join(THEME, 'plugins/aiad-core/data/literacy-table/santa.json'), 'utf8')).days.find((x) => String(x.day) === String(DAY));
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const built = path.join(here, 'santa-li.built.html');
fs.writeFileSync(built, fs.readFileSync(path.join(here, 'find-santa-linkedin.html'), 'utf8').replaceAll('THEME', pathToFileURL(THEME).href).replace('>DAYNUM<', '>' + d.day + '<').replace('>RIDDLE<', '>' + esc(d.riddle) + '<'));
const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const p = await b.newPage({ viewport: { width: 600, height: 600 }, deviceScaleFactor: 2 });
await p.goto(pathToFileURL(built).href, { waitUntil: 'networkidle' }); await p.evaluate(() => document.fonts.ready);
await p.locator('#post').screenshot({ path: path.join(OUT, `santa-day${d.day}-linkedin-1200x1200.png`) });
await b.close(); fs.rmSync(built); console.log('done');
