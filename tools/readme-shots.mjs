// README images: crop/resize the latest full-page screenshots to webp.
import sharp from 'sharp';
const src = 'D:/tmp/shots/';
const jobs = [['home-d', 'home', 1400, 2400], ['catalog-d', 'catalog', 1400, 1600], ['detail-d', 'detail', 1400, 1500], ['home-m', 'mobile', 390, 1700]];
for (const [inp, out, w, h] of jobs) {
  const img = sharp(src + inp + '.png'); const m = await img.metadata();
  await img.extract({ left: 0, top: 0, width: Math.min(w, m.width), height: Math.min(h, m.height) }).resize({ width: Math.min(w, 1200) }).webp({ quality: 70 }).toFile(`docs/${out}.webp`);
}
