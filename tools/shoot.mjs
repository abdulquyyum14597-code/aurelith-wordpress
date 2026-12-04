// usage: node tools/shoot.mjs <outDir> <baseUrl> name=path [name=path ...]
// Full-page screenshots at desktop (1440) and mobile (390).
import { chromium } from 'playwright';
const [outDir, base, ...pairs] = process.argv.slice(2);
const browser = await chromium.launch();
for (const [vw, vh, tag] of [[1440, 900, 'd'], [390, 844, 'm']]) {
  const page = await browser.newPage({ viewport: { width: vw, height: vh } });
  for (const p of pairs) {
    const [name, path] = p.split('=');
    try {
      await page.goto(base + path, { waitUntil: 'networkidle', timeout: 60000 });
      // scroll through so lazy images load before the full-page capture
      await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } scrollTo(0, 0); });
      await page.waitForTimeout(1200);
      await page.screenshot({ path: `${outDir}/${name}-${tag}.png`, fullPage: true });
      console.log('ok', name, tag);
    } catch (e) { console.log('fail', name, tag, e.message.split('\n')[0]); }
  }
  await page.close();
}
await browser.close();
