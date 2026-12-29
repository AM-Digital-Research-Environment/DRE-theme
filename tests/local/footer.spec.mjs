import {test, expect} from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import {renderFixture, routeFixture} from './fixtures.mjs';

for (const site of ['amira', 'icdl']) {
    test(`footer navigation and reflow on ${site}`, async ({page}) => {
        await routeFixture(page, renderFixture('footer', site));
        await page.goto('https://theme.test/');
        const footer = page.getByRole('contentinfo');
        const menu = footer.getByRole('navigation', {name: site === 'amira' ? 'Explore' : 'Browse'});
        const first = menu.getByRole('link').first();
        await expect(first).toHaveAttribute('href', site === 'amira' ? '/amira/page/research-items' : '/page/bibliography');
        await expect(footer.locator('img')).toHaveCount(site === 'amira' ? 2 : 0);
        for (const [width, mode, zoom] of [[1280, 'light', 100], [390, 'dark', 100], [320, 'dark', 200]]) {
            await page.setViewportSize({width, height: 900});
            await page.evaluate(({mode, zoom}) => {
                document.documentElement.dataset.theme = document.body.dataset.theme = mode;
                document.documentElement.style.fontSize = zoom + '%';
            }, {mode, zoom});
            await page.evaluate(() => document.fonts.ready);
            expect(await footer.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
            expect(Math.round((await first.boundingBox()).height)).toBeGreaterThanOrEqual(44);
            if (zoom === 100) {
                const results = await new AxeBuilder({page}).include('footer').withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
                expect(results.violations).toEqual([]);
            }
        }
    });
}
