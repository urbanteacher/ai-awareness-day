// Instagram Reel of the BBC Bitesize search film: reel-bitesize.html (9:16 frame) around gif-bitesize-search.html.
//   PW=<playwright dir> [CHROME=<chrome binary>] node render-reel-bitesize.mjs <out-dir>
// Writes bitesize-reel-1080x1920.mp4 (silent, 30 fps, last frame held 2.6 s) and bitesize-reel-cover-1080x1920.png.
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs'; import os from 'node:os'; import path from 'node:path'; import { pathToFileURL, fileURLToPath } from 'node:url';
const { chromium } = createRequire(process.env.PW + '/x.cjs')('playwright');
const here = path.dirname(fileURLToPath(import.meta.url)), THEME = pathToFileURL(path.resolve(here, '../..')).href;
const [OUT] = process.argv.slice(2); fs.mkdirSync(OUT, { recursive: true });
const film = path.join(here, 'bitesize-search.built.html'), reel = path.join(here, 'reel-bitesize.built.html');
fs.writeFileSync(film, fs.readFileSync(path.join(here, 'gif-bitesize-search.html'), 'utf8').replaceAll('THEME', THEME));
fs.writeFileSync(reel, fs.readFileSync(path.join(here, 'reel-bitesize.html'), 'utf8').replaceAll('THEME', THEME).replace('FILM', pathToFileURL(film).href));
const work = fs.mkdtempSync(path.join(os.tmpdir(), 'aiad-reel-'));
const b = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const p = await b.newPage({ viewport: { width: 540, height: 960 }, deviceScaleFactor: 2 });
await p.goto(pathToFileURL(reel).href, { waitUntil: 'networkidle' });
await p.evaluate(() => document.fonts.ready);
const f = p.frames().find((x) => x.url().includes('bitesize-search.built'));
await f.evaluate(() => window.__ready);
const DURATION = await f.evaluate(() => window.DURATION), FPS = 30, n = Math.round(FPS * DURATION);
for (let i = 0; i < n; i++) {
  await f.evaluate((t) => window.seek(t), i / FPS);
  await p.locator('#reel').screenshot({ path: path.join(work, String(i).padStart(4, '0') + '.png') });
}
await b.close(); fs.rmSync(film); fs.rmSync(reel);
const last = path.join(work, String(n - 1).padStart(4, '0') + '.png');
fs.copyFileSync(last, path.join(OUT, 'bitesize-reel-cover-1080x1920.png'));
for (let i = 0; i < 78; i++) fs.copyFileSync(last, path.join(work, String(n + i).padStart(4, '0') + '.png'));
const enc = path.join(os.tmpdir(), 'aiad-motion-encode');
if (!fs.existsSync(enc)) execFileSync('swiftc', ['-O', '-swift-version', '5', path.resolve(here, '../motion/encode.swift'), '-o', enc]);
const mp4 = path.join(OUT, 'bitesize-reel-1080x1920.mp4');
execFileSync(enc, [work, mp4, String(FPS)], { stdio: 'inherit' });
fs.rmSync(work, { recursive: true });
console.log(path.basename(mp4), (fs.statSync(mp4).size / 1048576).toFixed(1) + ' MB,', n + 78, 'frames');
