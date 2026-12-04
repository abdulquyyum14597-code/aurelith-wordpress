// contact sheet of a folder of images -> png (visual check of downloaded media)
import { chromium } from 'playwright';
import fs from 'fs';
import path from 'path';
import { pathToFileURL } from 'url';

const [dir, out] = process.argv.slice(2);
const imgs = fs.readdirSync(dir).filter(f => /\.(webp|jpg|png)$/.test(f));
const cells = imgs.map(f => `<figure style="margin:0"><img src="${pathToFileURL(path.resolve(dir, f))}" style="width:100%;height:160px;object-fit:cover;display:block"><figcaption>${f}</figcaption></figure>`).join('');
const html = `<body style="margin:0;display:grid;grid-template-columns:repeat(7,1fr);gap:4px;font:11px sans-serif">${cells}</body>`;
const tmp = path.resolve('D:/tmp/sheet.html');
fs.writeFileSync(tmp, html);
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1400, height: 900 } });
await p.goto(pathToFileURL(tmp).href);
await p.waitForTimeout(1500);
await p.screenshot({ path: out, fullPage: true });
await b.close();
