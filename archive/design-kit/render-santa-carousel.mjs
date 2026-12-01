// Find Santa Instagram carousel: PW=<playwright dir> [CHROME=<chrome>] node render-santa-carousel.mjs <out folder> <day>
// Slide 1, the riddle (find-santa-riddle-post.html); 2 the hint, 3 the answer, 4 find Santa tomorrow (find-santa-carousel.html).
// Day 1 only for now: the hint and answer in find-santa-carousel.html are written for day 1 (Virtual Assistant).
import { createRequire } from 'node:module';
import fs from 'node:fs'; import path from 'node:path'; import { pathToFileURL, fileURLToPath } from 'node:url';
const { chromium } = createRequire(process.env.PW + '/x.cjs')('playwright');
const here = path.dirname(fileURLToPath(import.meta.url)), THEME = path.resolve(here, '../..');
const [OUT, DAY = '1'] = process.argv.slice(2); fs.mkdirSync(OUT, { recursive: true });
const santa = JSON.parse(fs.readFileSync(path.join(THEME, 'plugins/aiad-core/data/literacy-table/santa.json'), 'utf8'));
const d = santa.days.find((x) => String(x.day) === String(DAY));
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const p = await b.newPage({ viewport: { width: 1080, height: 1350 } });
const one = path.join(here, 'santa-c1.built.html'), rest = path.join(here, 'santa-c2.built.html');
fs.writeFileSync(one, fs.readFileSync(path.join(here, 'find-santa-riddle-post.html'), 'utf8').replaceAll('THEME', pathToFileURL(THEME).href).replace('DAYNUM', String(d.day)).replace('>RIDDLE<', '>' + esc(d.riddle) + '<'));
fs.writeFileSync(rest, fs.readFileSync(path.join(here, 'find-santa-carousel.html'), 'utf8').replaceAll('THEME', pathToFileURL(THEME).href).replaceAll('DAYNUM', String(d.day)));
await p.goto(pathToFileURL(one).href, { waitUntil: 'networkidle' }); await p.evaluate(() => document.fonts.ready);
await p.locator('#post').screenshot({ path: path.join(OUT, `santa-day${d.day}-1-riddle.png`) });
await p.goto(pathToFileURL(rest).href, { waitUntil: 'networkidle' }); await p.evaluate(() => document.fonts.ready);
const names = ['2-hint', '3-answer', '4-tomorrow'];
for (let i = 0; i < 3; i++) await p.locator('#s' + (i + 2)).screenshot({ path: path.join(OUT, `santa-day${d.day}-${names[i]}.png`) });
await b.close(); fs.rmSync(one); fs.rmSync(rest); console.log('4 slides');
