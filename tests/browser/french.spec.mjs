/**
 * The French site beside the English one. It is a site of its own, with its own
 * settings, so it can fall behind while every English page stays right: its
 * record pages once lacked the image viewer and named most fields in English.
 */
import { test, expect, collectDreAssetVersions, versionAtLeast, watchErrors } from './read-only-test.mjs';
import { getSurface } from './surfaces.mjs';

for (const id of ['home-fr', 'item-record-fr']) {
    test(`${getSurface(id).label} is in French, with one heading and no runtime errors`, async ({ page }) => {
        const errors = watchErrors(page);
        const response = await page.goto(getSurface(id).path, { waitUntil: 'load' });
        expect(response.status()).toBe(200);
        await expect(page.locator('html')).toHaveAttribute('lang', /^fr\b/);
        await expect(page.locator(id === 'item-record-fr' ? '#content > h1' : 'h1')).toHaveCount(1);
        expect(errors).toEqual([]);
    });
}

test('a French record translates the field names of its template', async ({ page }) => {
    await page.goto(getSurface('item-record-fr').path, { waitUntil: 'domcontentloaded' });
    const { versions } = (await collectDreAssetVersions(page))['DRE-theme'];
    test.skip(!versions.some((version) => versionAtLeast(version, '2.70.0')), 'template labels are translated since DRE-theme 2.70.0');
    const names = (await page.locator('.record dt').allTextContents()).map((name) => name.trim());
    expect(names).toContain('Projet parent');
    for (const english of ['Parent project', 'Author', 'Created Date', 'Place of Origin']) expect(names).not.toContain(english);
});

test('a French record shows the blocks of the English one', async ({ page }) => {
    const blocks = async (id) => {
        await page.goto(getSurface(id).path, { waitUntil: 'domcontentloaded' });
        return page.locator('#content').evaluate((main) => ['.block-mirador', '.media-embeds', '.media-list', '.item-sets', '.site-pages',
            '#linked-resources', '.dashboard-block', '.semantic-similar-block', '.content-neighbours']
            .filter((selector) => main.querySelector(selector)));
    };
    const english = await blocks('item-record');
    expect(await blocks('item-record-fr'), 'Omeka keeps record-page blocks per site: give the French site the English one\'s (README, "Several languages")')
        .toEqual(english);
});
