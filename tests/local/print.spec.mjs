import {test, expect} from '@playwright/test';
import {renderFixture, routeFixture} from './fixtures.mjs';

// What a reader gets on paper (utilities/_print.scss). That the layout links
// the stylesheet for every medium, without which none of this applies, is
// tests/LayoutTest.php's to check.
const html = renderFixture('research');
const box = (locator) => locator.evaluate(node => {
    const {top, bottom, left, right, width, height} = node.getBoundingClientRect();
    return {top, bottom, left, right, width, height};
});

async function printed(page, {width = 1280} = {}) {
    await page.setViewportSize({width, height: 900});
    await routeFixture(page, html);
    await page.goto('https://theme.test/');
    await page.emulateMedia({media: 'print', reducedMotion: 'reduce'});
}

test('the linked records print whole, without the controls around them', async ({page}) => {
    await page.setViewportSize({width: 700, height: 900});
    // Enough records to overflow the box they scroll in on screen.
    await routeFixture(page, html);
    await page.goto('https://theme.test/');
    const list = page.locator('.connections');
    await list.evaluate(node => {
        const [card] = node.children;
        for (let i = 0; i < 40; i++) node.append(card.cloneNode(true));
    });
    const clipped = () => list.evaluate(node => node.scrollHeight - node.clientHeight);
    expect(await clipped()).toBeGreaterThan(100);
    await page.emulateMedia({media: 'print'});
    expect(await clipped()).toBeLessThanOrEqual(1);

    await expect(page.locator('.resources-linked__summary')).toBeVisible();
    await expect(page.locator('.resources-linked__filter')).toBeHidden();
    await expect(page.getByText('Search linked records by title')).toBeHidden();
    await expect(page.locator('.resources-linked__overview')).toBeHidden();
    await expect(page.locator('.resources-linked .pagination')).toBeHidden();
});

test('cards Masonry has placed print one under the other', async ({page}) => {
    await printed(page);
    // The inline styles Masonry leaves on the container and its cards.
    await page.locator('.resource-grid').evaluate(grid => {
        grid.style.cssText = 'position: relative; height: 120px';
        grid.querySelectorAll('.resource').forEach((card, i) => {
            card.style.cssText = `position: absolute; left: ${(i % 3) * 33}%; top: ${Math.floor(i / 3) * 60}px; transform: translate3d(-200px, 90px, 0)`;
        });
    });
    const cards = await page.locator('.resource-grid .resource').all();
    const boxes = await Promise.all(cards.map(box));
    // Half a pixel of grace: Firefox places the next card 0.00003px early.
    for (let i = 1; i < boxes.length; i++) expect(boxes[i].top).toBeGreaterThan(boxes[i - 1].bottom - 0.5);
    expect((await box(page.locator('.resource-grid'))).height).toBeGreaterThan(120);
});

test('an outside link prints its address once, and the site chrome does not print', async ({page}) => {
    await printed(page);
    const after = await page.locator('#content').evaluate(content => {
        content.insertAdjacentHTML('beforeend', `
            <a class="breadcrumb-trail__link" href="https://theme.test/item-set/1">Publications</a>
            <span class="value-content value-content--address"><a href="https://example.org/a">https://example.org/a</a></span>
            <span class="record-apparatus__value record-apparatus__value--address"><a href="https://doi.org/10.1/x">10.1/x</a></span>
            <span class="value-content"><a href="https://example.org/b">A labelled source</a></span>`);
        return [...content.querySelectorAll(':scope > a, :scope > span a')].slice(-4)
            .map(link => getComputedStyle(link, '::after').content);
    });
    expect(after.slice(0, 3)).toEqual(['none', 'none', 'none']);
    expect(after[3]).toContain('https://example.org/b');
    await expect(page.locator('.main-header')).toBeHidden();
    await expect(page.locator('.browse-controls')).toBeHidden();
});
