import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import {themeScript} from '../support/theme-script.mjs';
const html = execFileSync('php', ['tests/support/browser-fixture.php'], {encoding:'utf8'});
const css = readFileSync('asset/css/style.css', 'utf8');
async function fixture(page, width, mode) {
    await page.setViewportSize({width, height:900});
    await page.route('https://theme.test/**', route => route.fulfill({contentType:'text/html',body:html}));
    await page.goto('https://theme.test/');
    // Match the real layout: resolve both theme attributes before CSS can paint.
    await page.emulateMedia({reducedMotion:'reduce'});
    await page.evaluate(theme => {
        // As the layout's head script: JavaScript runs, so html.js (which
        // reveals the script-driven controls) and both theme attributes.
        document.documentElement.classList.add('js');
        document.documentElement.dataset.theme = theme;
        document.body.dataset.theme = theme;
    }, mode);
    await page.addStyleTag({content: css});
    // Every real page loads utils.js before any theme script (layout.phtml).
    await page.addScriptTag({path: themeScript('utils')});
}
for (const width of [375, 1280]) for (const mode of ['light', 'dark']) {
    test(`fallback grid and keyboard annotations ${width} ${mode}`, async ({page}) => {
        await fixture(page, width, mode);
        const cards = page.locator('.resource');
        for (const card of await cards.all()) await expect(card).toBeVisible();
        const boxes = await cards.evaluateAll(nodes => nodes.map(n => {const r=n.getBoundingClientRect();return {top:r.top,bottom:r.bottom,left:r.left,right:r.right};}));
        for (let i=0;i<boxes.length;i++) for (let j=i+1;j<boxes.length;j++) {
            const a=boxes[i], b=boxes[j];
            expect(a.bottom <= b.top || b.bottom <= a.top || a.right <= b.left || b.right <= a.left).toBeTruthy();
        }
        const summary = page.locator('summary.has-annotation');
        await summary.focus(); await page.keyboard.press('Enter');
        await expect(page.locator('details')).toHaveAttribute('open','');
        await expect(page.getByText('Editorial note')).toBeVisible();
        await page.addScriptTag({path: themeScript('annotations')});
        await page.keyboard.press('Escape');
        await expect(page.locator('details')).not.toHaveAttribute('open','');
        await expect(summary).toBeFocused();
        // The stylesheet is injected after load, so controls transition from the
        // UA's grey to the theme's colours; axe must see where they settle, not
        // a mid-transition mix (WebKit on CI caught the pager's Go button there).
        // finish() jumps each to its end: waiting on `finished` hung on CI.
        await page.evaluate(() => document.getAnimations()
            .filter(animation => animation instanceof CSSTransition)
            .forEach(animation => animation.finish()));
        const results = await new AxeBuilder({page}).include('main').withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();
        expect(results.violations).toEqual([]);
        await page.screenshot({path:`test-results/local/${width}-${mode}.png`,fullPage:true});
    });
}
// DESIGN-INTEGRATION.md: paging is a high-frequency control at
// --size-control-lg, the 44px touch target DRE Search's pager also uses.
for (const width of [375, 1280]) {
    test(`pager controls are 44px touch targets at ${width}`, async ({page}) => {
        await fixture(page, width, 'light');
        const controls = page.locator('.pagination .button');
        expect(await controls.count()).toBeGreaterThanOrEqual(2);
        for (const control of await controls.all()) {
            const box = await control.boundingBox();
            // Rounded: Firefox lays 2.75rem out as 43.99997px.
            expect(Math.round(box.width)).toBeGreaterThanOrEqual(44);
            expect(Math.round(box.height)).toBeGreaterThanOrEqual(44);
        }
    });
}
for (const width of [320, 375]) {
    test(`the pager stays inside the text column at ${width}`, async ({page}) => {
        await fixture(page, width, 'light');
        // As many pages as AMIRA's item list has.
        await page.locator('.page-count').evaluateAll(nodes => nodes.forEach(node => { node.textContent = 'of 505'; }));
        const outside = await page.locator('.pagination').evaluateAll(pagers => pagers.flatMap(pager => {
            const column = pager.getBoundingClientRect();
            return [...pager.querySelectorAll('.button, input:not([type=hidden])')]
                .map(node => node.getBoundingClientRect())
                .filter(box => box.left < column.left - 0.5 || box.right > column.right + 0.5)
                .map(box => [box.left - column.left, box.right - column.right]);
        }));
        expect(outside).toEqual([]);
        await page.locator('.pagination').first().screenshot({path: `test-results/local/pager-${width}.png`});
    });
}
test('a plain button takes the theme focus ring from the keyboard, in every engine', async ({page}) => {
    // The layout toggle has no focus rule of its own. normalize's
    // button:-moz-focusring (a 1px dotted outline) once out-ranked the global
    // :focus-visible ring in Firefox.
    await fixture(page, 1280, 'light');
    await page.getByRole('button', {name: 'Grid', exact: true}).focus();
    await page.keyboard.press('Tab');
    const list = page.getByRole('button', {name: 'List', exact: true});
    await expect(list).toBeFocused();
    const ring = await list.evaluate(el => {
        const s = getComputedStyle(el);
        return {style: s.outlineStyle, width: parseFloat(s.outlineWidth)};
    });
    expect(ring).toEqual({style: 'solid', width: 2});
});
for (const mode of ['light', 'dark']) {
    test(`focus inside the bold masthead is drawn in its own ink, the search field's included, in ${mode} mode`, async ({page}) => {
        await fixture(page, 390, mode);
        await page.evaluate(() => {
            document.body.dataset.brand = 'bold';
            document.body.insertAdjacentHTML('afterbegin', `<section class="site-banner"><div class="site-banner__inner">
                <a class="site-banner__link" href="#a">Browse</a>
                <form class="site-banner__search"><input type="search" class="site-banner__search-input" aria-label="Search"></form>
                </div></section>`);
        });
        await page.keyboard.press('Tab');
        for (const selector of ['.site-banner__link', '.site-banner__search-input']) {
            const control = page.locator(selector);
            await control.focus();
            const {outline, ink} = await control.evaluate(node => {
                const s = getComputedStyle(node);
                const probe = node.closest('.site-banner').appendChild(document.createElement('i'));
                probe.style.color = 'var(--masthead-ink)';
                return {outline: `${s.outlineStyle} ${s.outlineColor}`, ink: getComputedStyle(probe).color};
            });
            expect(outline, selector).toBe(`solid ${ink}`);
        }
        // The masthead's own field rules, not the general input's.
        await expect(page.locator('.site-banner__search-input')).toHaveCSS('margin-bottom', '0px');
    });
}

test('an open annotation closes on a click outside it', async ({page}) => {
    await fixture(page, 1280, 'light');
    await page.addScriptTag({path: themeScript('annotations')});
    await page.locator('summary.has-annotation').click();
    await expect(page.locator('details.annotation-btn')).toHaveAttribute('open', '');
    await page.getByText('Editorial note').click();
    await expect(page.locator('details.annotation-btn')).toHaveAttribute('open', '');
    await page.mouse.click(5, 5);
    await expect(page.locator('details.annotation-btn')).not.toHaveAttribute('open', '');
});

test('failed Masonry leaves readable cards and view switching works', async ({page}) => {
    const errors = []; page.on('pageerror', e => errors.push(e.message));
    await fixture(page, 1280, 'light');
    await page.evaluate(() => { window.Masonry = class { constructor() { throw new Error('blocked asset'); } }; });
    await page.addScriptTag({path: themeScript('browse')});
    await expect(page.locator('.resources')).not.toHaveClass(/is-masonry/);
    await page.getByRole('button',{name:'List',exact:true}).click();
    await expect(page.locator('.resources')).toHaveClass(/resource-list/);
    await page.getByRole('button',{name:'Grid',exact:true}).click();
    await expect(page.locator('.resource').first()).toBeVisible();
    expect(errors).toEqual([]);
});
