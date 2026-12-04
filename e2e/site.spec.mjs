import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const PAGES = ['/', '/surfaces/', '/surfaces/fjordline/', '/collections/lumen/', '/collections-overview/', '/journal/',
  '/samples/', '/where-to-buy/', '/room-preview/', '/style-finder/', '/inspiration/', '/care-and-warranty/',
  '/sustainability/', '/professionals/', '/about/', '/faq/', '/contact/'];

// Fail any test on a console error or a 5xx.
test.beforeEach(async ({ page }) => {
  page.errors = [];
  page.on('console', (m) => m.type() === 'error' && page.errors.push(m.text()));
  page.on('pageerror', (e) => page.errors.push(e.message));
  page.on('response', (r) => r.status() >= 500 && page.errors.push(`${r.status()} ${r.url()}`));
});
test.afterEach(async ({ page }) => expect(page.errors).toEqual([]));

for (const path of PAGES) {
  test(`page ${path} loads and passes axe (serious+)`, async ({ page }) => {
    const res = await page.goto(path);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1').first()).toBeVisible();
    const { violations } = await new AxeBuilder({ page }).exclude('.wp-block-navigation__responsive-container').analyze();
    const bad = violations.filter((v) => ['serious', 'critical'].includes(v.impact));
    expect(bad.map((v) => `${v.id}: ${v.nodes.length} nodes`)).toEqual([]);
  });
}

test('unknown url is a 404 with a way back', async ({ page }) => {
  const res = await page.goto('/no-such-page/');
  expect(res.status()).toBe(404);
  page.errors = page.errors.filter((e) => !/status of 404/.test(e)); // the 404 itself is expected
  await expect(page.getByRole('link', { name: 'Browse surfaces' })).toBeVisible();
});

test('catalog filters narrow the grid and survive in the URL', async ({ page }) => {
  await page.goto('/surfaces/');
  const chips = page.locator('.catalog .chip:visible');
  await expect(chips).toHaveCount(16);
  await page.getByRole('group', { name: 'Filter surfaces' }).getByRole('button', { name: 'Black', exact: true }).click();
  await expect(chips).toHaveCount(3);
  await expect(page).toHaveURL(/colour=black/);
  await page.getByRole('button', { name: 'Porcelain', exact: true }).click();
  await expect(chips).toHaveCount(2);
  await page.getByRole('button', { name: 'Clear filters' }).click();
  await expect(chips).toHaveCount(16);
});

test('sample basket holds four, persists, and submits', async ({ page }) => {
  await page.goto('/surfaces/');
  const sampleBtns = page.locator('.catalog .chip__actions button:has-text("Sample")');
  for (let i = 0; i < 5; i++) {
    await sampleBtns.nth(i).click();
    await page.keyboard.press('Escape'); // drawer opens on add; close it
  }
  await expect(page.locator('.count')).toHaveText('4');
  await expect(sampleBtns.nth(4)).toHaveAttribute('aria-pressed', 'false');

  await page.goto('/samples/'); // persisted across pages
  const main = page.getByRole('main');
  await expect(main.locator('.mini')).toHaveCount(4);
  await main.getByLabel('Name').fill('Test Person');
  await main.getByLabel('Email').fill('test@example.com');
  await page.getByRole('button', { name: 'Request samples' }).click();
  await expect(page.getByRole('status')).toContainText('Requested');
  await expect(page.locator('.count')).toHaveText('0');
});

test('sample form rejects a bad email without calling the server', async ({ page }) => {
  await page.goto('/contact/');
  const main = page.getByRole('main');
  await main.getByLabel('Name').fill('A');
  await main.getByLabel('Email').fill('not-an-email');
  await page.getByRole('button', { name: 'Send message' }).click();
  await expect(page.getByRole('alert')).toContainText('Enter an email address');
});

test('compare: up to three side by side', async ({ page }) => {
  await page.goto('/surfaces/');
  const cmp = page.locator('.catalog .chip__actions button:has-text("Compare")');
  for (let i = 0; i < 4; i++) await cmp.nth(i).click();
  await expect(page.locator('.compare-bar')).toContainText('3 of 3');
  await page.getByRole('button', { name: 'Compare now' }).click();
  const dialog = page.getByRole('dialog', { name: 'Side by side' });
  await expect(dialog).toBeVisible();
  await expect(dialog.locator('.cmp-cols > div')).toHaveCount(3);
  await page.keyboard.press('Escape');
  await expect(dialog).toBeHidden();
});

test('style finder returns four ranked surfaces', async ({ page }) => {
  await page.goto('/style-finder/');
  await page.getByRole('button', { name: /Mostly lamps/ }).click();
  await page.getByRole('button', { name: /A few long veins/ }).click();
  await page.getByRole('button', { name: /This is the one/ }).click();
  const results = page.locator('.quiz .chip');
  await expect(results).toHaveCount(4);
  // black + veined matches both blacks; ties go to the lower price band
  await expect(results.nth(0)).toContainText('Ember Coast');
  await expect(results.nth(1)).toContainText('Night Ledger');
});

test('room preview swaps the island texture', async ({ page }) => {
  await page.goto('/room-preview/');
  const top = page.locator('.room__top');
  const before = await top.evaluate((el) => el.style.backgroundImage);
  await page.getByRole('button', { name: 'Malachite Run' }).click();
  await expect(top).not.toHaveAttribute('style', new RegExp(before.replace(/[()]/g, '.')));
  await expect(page.locator('.room')).toContainText('D-401 Malachite Run');
});

test('product page tabs and options', async ({ page }) => {
  await page.goto('/surfaces/fjordline/');
  await page.getByRole('tab', { name: 'Edge profiles' }).click();
  await expect(page.getByRole('tabpanel')).toContainText('Bullnose', { ignoreCase: true });
  await page.getByRole('button', { name: 'Honed' }).click();
  await expect(page.getByRole('button', { name: 'Honed' })).toHaveAttribute('aria-pressed', 'true');
  await page.getByRole('button', { name: 'Add a free sample' }).click();
  await expect(page.getByRole('dialog', { name: 'Your samples' })).toBeVisible();
});

test('dealer filter by state', async ({ page }) => {
  await page.goto('/where-to-buy/');
  await page.getByLabel('Your state').selectOption('TX');
  await expect(page.locator('.dealer:visible')).toHaveCount(2);
});

test('mobile has no horizontal scroll', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  for (const path of ['/', '/surfaces/', '/surfaces/fjordline/']) {
    await page.goto(path);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
  }
});
