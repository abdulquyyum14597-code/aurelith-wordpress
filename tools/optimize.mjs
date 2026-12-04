// Recompress theme images in place; make 480x640 "-sm" slab chips and 800w "-md" photos for srcset. Idempotent.
import sharp from 'sharp';
import fs from 'fs';
const dir = 'theme/aurelith/assets/img/';
for (const f of fs.readdirSync(dir).filter((f) => f.endsWith('.webp') && !/-(sm|md)\.webp$/.test(f))) {
  const src = fs.readFileSync(dir + f); // read first: writing over the same path
  const slab = f.startsWith('slab-');
  const big = await sharp(src).resize({ width: slab ? 900 : 1600, withoutEnlargement: true }).webp({ quality: slab ? 70 : 66, effort: 6 }).toBuffer();
  if (big.length < src.length) fs.writeFileSync(dir + f, big);
  if (!slab) await sharp(src).resize({ width: 800 }).webp({ quality: 64, effort: 6 }).toFile(dir + f.replace('.webp', '-md.webp'));
  if (slab) await sharp(src).resize(480, 640, { fit: 'cover' }).webp({ quality: 68, effort: 6 }).toFile(dir + f.replace('.webp', '-sm.webp'));
}
