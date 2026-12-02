// Find Santa Instagram carousel: PW=<playwright dir> [CHROME=<chrome>] node render-santa-carousel.mjs <out folder> <day>
// Slide 1, the riddle (find-santa-riddle-post.html); 2 the hint, 3 the answer, 4 find Santa tomorrow (find-santa-carousel.html).
// Any day: the hint (the answer's family, as on the site), its tiles, the answer's picture, definition and talk question come
// from elements.json and lists.json. TIPS holds the one line under the hint for each day (a generic line otherwise).
import { createRequire } from 'node:module';
import fs from 'node:fs'; import path from 'node:path'; import { pathToFileURL, fileURLToPath } from 'node:url';
const { chromium } = createRequire(process.env.PW + '/x.cjs')('playwright');
const here = path.dirname(fileURLToPath(import.meta.url)), THEME = path.resolve(here, '../..');
const [OUT, DAY = '1'] = process.argv.slice(2); fs.mkdirSync(OUT, { recursive: true });
const santa = JSON.parse(fs.readFileSync(path.join(THEME, 'plugins/aiad-core/data/literacy-table/santa.json'), 'utf8'));
const d = santa.days.find((x) => String(x.day) === String(DAY));
const T = (f) => JSON.parse(fs.readFileSync(path.join(THEME, 'plugins/aiad-core/data/literacy-table', f), 'utf8'));
const els = T('elements.json').elements, fams = T('lists.json').families;
const ans = els.find((e) => e.sym === d.sym), fam = fams.find((f) => f.key === ans.family);
const COL = { foundations: ['#E3E8EF', '#334155'], generative: ['#EEE6FF', '#6D28D9'], predictive: ['#DFE9FF', '#1D4ED8'], agents: ['#FFEDD5', '#B45309'], automation: ['#D5F2EC', '#0F766E'], governance: ['#FFE1E7', '#BE123C'], infra: ['#E8F3D6', '#3F6212'] };
const TIPS = { 1: 'Look along that family on the AI Literacy Periodic Table. Which word would set a timer for the mince pies?',
  2: 'Look along that family on the AI Literacy Periodic Table. Which word is smaller than a word but bigger than a letter?' };
const svg = fs.readFileSync(path.join(THEME, 'plugins/aiad-core/assets/images/literacy-table', d.sym.toLowerCase() + '.svg'), 'utf8').replace(/<!--[\s\S]*?-->/g, '');
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const p = await b.newPage({ viewport: { width: 1080, height: 1350 } });
const one = path.join(here, 'santa-c1.built.html'), rest = path.join(here, 'santa-c2.built.html');
fs.writeFileSync(one, fs.readFileSync(path.join(here, 'find-santa-riddle-post.html'), 'utf8').replaceAll('THEME', pathToFileURL(THEME).href).replace('DAYNUM', String(d.day)).replace('>RIDDLE<', '>' + esc(d.riddle) + '<'));
fs.writeFileSync(rest, fs.readFileSync(path.join(here, 'find-santa-carousel.html'), 'utf8').replaceAll('THEME', pathToFileURL(THEME).href).replaceAll('DAYNUM', String(d.day))
  .replace('FAMP', COL[ans.family][0]).replace('FAMD', COL[ans.family][1]).replace('FAMNAME', esc(fam.name))
  .replace('>TIP<', '>' + esc(TIPS[d.day] || 'Look along that family on the AI Literacy Periodic Table. Which word fits the riddle?') + '<')
  .replace('FAMGRID', els.filter((e) => e.family === ans.family).map((e) => `<span>${e.sym}<small>${esc(e.name)}</small></span>`).join(''))
  .replace('ANSSYM', ans.sym).replace('ANSSVG', () => svg).replace('ANSNAME', esc(ans.name)).replace('ANSDEF', esc(ans.def)).replace('ANSTALK', esc(ans.talk))
  .replace('CAL25', Array.from({ length: 25 }, (_, i) => `<i class="${i + 1 <= d.day ? 'done' : i + 1 === d.day + 1 ? 'next' : ''}">${i + 1}</i>`).join('')));
await p.goto(pathToFileURL(one).href, { waitUntil: 'networkidle' }); await p.evaluate(() => document.fonts.ready);
await p.locator('#post').screenshot({ path: path.join(OUT, `santa-day${d.day}-1-riddle.png`) });
await p.goto(pathToFileURL(rest).href, { waitUntil: 'networkidle' }); await p.evaluate(() => document.fonts.ready);
const names = ['2-hint', '3-answer', '4-tomorrow'];
for (let i = 0; i < 3; i++) await p.locator('#s' + (i + 2)).screenshot({ path: path.join(OUT, `santa-day${d.day}-${names[i]}.png`) });
await b.close(); fs.rmSync(one); fs.rmSync(rest); console.log('4 slides');
