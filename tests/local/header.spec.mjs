import {test, expect} from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import {readFileSync} from 'node:fs';
import {renderFixture, routeFixture} from './fixtures.mjs';
import {themeScript} from '../support/theme-script.mjs';
const html = renderFixture('header');
async function fixture(page, width, enhance = true) {
    await page.setViewportSize({width, height:850});
    await routeFixture(page, html);
    await page.goto('https://theme.test/');
    if (enhance) {
        await page.addScriptTag({path: themeScript('navigation')});
        await page.addScriptTag({path: themeScript('script')});
    }
}
for (const width of [320, 390]) {
    test(`navigation baseline survives a missing navigation script at ${width}`, async ({page}) => {
        await fixture(page, width, false);
        await page.addScriptTag({path: themeScript('script')});
        await expect(page.locator('.main-navigation').getByRole('link', {name:'Project archive', exact:true})).toBeVisible();
        await expect(page.locator('.main-navigation__toggle')).toBeHidden();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
    });
}
// A real page sets html.js before the header. Between first paint and
// navigation.js's DOMContentLoaded init the menu must already be closed:
// v2.32 painted the whole tree expanded there, then snapped it shut.
const jsHtml = html.replace('<html lang="en">', '<html lang="en" class="js">');
for (const width of [390, 1280]) {
    test(`with JavaScript the menu paints closed before navigation.js runs at ${width}`, async ({page}) => {
        await page.setViewportSize({width, height:850});
        await routeFixture(page, jsHtml);
        await page.goto('https://theme.test/');
        const nested = page.locator('.main-navigation').getByRole('link', {name:'Project archive', exact:true});
        // No navigation.js at all: by window load the header falls back to the expanded list.
        await expect(page.locator('.main-header')).toHaveClass(/nav-failed/);
        await expect(nested).toBeVisible();
        // The window before init, when the script is merely still coming.
        await page.evaluate(() => document.querySelector('.main-header').classList.remove('nav-failed'));
        await expect(nested).toBeHidden();
        if (width < 1200) await expect(page.locator('.main-navigation__toggle')).toBeVisible();
        else await expect(page.locator('.main-navigation').getByRole('link', {name:'Research', exact:true})).toBeVisible();
    });
}
test('navigation remains usable with all JavaScript disabled', async ({browser}) => {
    const context = await browser.newContext({javaScriptEnabled:false, viewport:{width:390,height:850}});
    const page = await context.newPage();
    await routeFixture(page, html);
    await page.goto('https://theme.test/');
    await expect(page.getByRole('link',{name:'Project archive',exact:true})).toBeVisible();
    await expect(page.locator('.core-search').first().getByRole('searchbox')).toBeVisible();
    await context.close();
});
test('mobile drawer survives scrolling and resize, supports deep links, and releases focus at desktop', async ({page}) => {
    // A fake clock steps the resize debounce instead of sleeping through it.
    await page.clock.install();
    await fixture(page, 390);
    await page.addScriptTag({path: themeScript('shortlist')});
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
    const toggle = page.getByRole('button', {name:'Open menu',exact:true});
    await toggle.click();
    await page.getByRole('navigation', {name:'Mobile navigation'}).getByRole('link',{name:'Research',exact:true}).click();
    await page.getByRole('navigation', {name:'Mobile navigation'}).getByRole('link',{name:'Projects',exact:true}).click();
    await expect(page.getByRole('navigation', {name:'Mobile navigation'}).getByRole('link',{name:'Project archive',exact:true})).toBeVisible();
    await page.setViewportSize({width:390,height:750});
    await page.clock.runFor(200);
    await expect(page.locator('.main-navigation__toggle')).toHaveAttribute('aria-expanded','true');
    await page.keyboard.press('Escape');
    await expect(toggle).toBeFocused();
    await page.evaluate(() => scrollTo(0,400));
    await page.clock.runFor(50);
    await expect(page.locator('.main-header')).not.toHaveClass(/is-scrolled-away/);
    await toggle.click();
    // The drawer parks below the measured header, which script.js writes as --header-height.
    await expect.poll(() => page.evaluate(() => {
        const header = document.querySelector('.main-header').getBoundingClientRect();
        const drawer = document.getElementById('menu-drawer').getBoundingClientRect();
        return Math.abs(drawer.top - header.bottom) <= 1;
    })).toBe(true);
    await page.setViewportSize({width:1280,height:850});
    await page.clock.runFor(200);
    await expect(page.locator('.main-header')).toHaveAttribute('data-nav','inline');
    await expect(page.locator('.main-navigation a').first()).toBeFocused();
    await expect(page.locator('#menu-drawer')).toHaveAttribute('inert','');
});
test('fallback search has distinct IDs, disclosure state, Escape and a GET destination', async ({page}) => {
    await fixture(page,390);
    const button = page.locator('.core-search').first().getByRole('button',{name:'Search',exact:true});
    await button.click();
    await expect(button).toHaveAttribute('aria-expanded','true');
    const input = page.locator('.core-search').first().getByRole('searchbox');
    await expect(input).toBeFocused();
    await input.fill('Archive');
    await page.keyboard.press('Escape');
    await expect(button).toBeFocused();
    await expect(button).toHaveAttribute('aria-expanded','false');
    await button.click();
    await input.press('Enter');
    await expect(page).toHaveURL(/index\/search\?fulltext_search=Archive/);
});
test('complete chrome passes accessibility checks at enlarged text and forced colors', async ({page}) => {
    await fixture(page,390);
    await page.emulateMedia({forcedColors:'active', reducedMotion:'reduce'});
    await page.addStyleTag({content:'html { font-size: 200%; }'});
    const results = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();
    expect(results.violations).toEqual([]);
});
test('in forced colours the menu button keeps its bars, and the current section is marked', async ({page}) => {
    await page.emulateMedia({forcedColors: 'active', reducedMotion: 'reduce'});
    await fixture(page, 390);
    const toggle = page.locator('.main-navigation__toggle');
    await expect(toggle).toBeVisible();
    const colours = await toggle.evaluate(button => [button, ...button.querySelectorAll('span:not(.sr-only)')]
        .map(node => getComputedStyle(node).backgroundColor));
    expect(colours).toHaveLength(4);
    for (const bar of colours.slice(1)) expect(bar).not.toBe(colours[0]);

    await page.setViewportSize({width: 1280, height: 850});
    const item = page.locator('.main-navigation .navigation > li').first();
    await item.evaluate(node => node.classList.add('active'));
    await expect(item.locator(':scope > a')).toHaveCSS('text-decoration-line', 'underline');
});
test('shortlist saves, survives reload, clears with undo and exports', async ({page}) => {
    await fixture(page,1280);
    await page.addScriptTag({path: themeScript('shortlist')});
    // One name per toggle, with the record's title for context; the count is
    // part of the shortlist button's name.
    await page.getByRole('button',{name:'Save record: A record',exact:true}).click();
    await expect(page.getByRole('button',{name:'Research shortlist 1',exact:true})).toBeVisible();
    await page.getByRole('button',{name:/^Research shortlist/}).click();
    await expect(page.locator('[data-shortlist-list]')).toContainText('A record');
    for (const format of ['md', 'csv', 'json']) {
        await page.locator('[data-shortlist-format]').selectOption(format);
        const download = page.waitForEvent('download');
        await page.getByRole('button',{name:'Export list',exact:true}).click();
        const file = await download;
        expect(file.suggestedFilename()).toBe(`research-shortlist.${format}`);
        const content = readFileSync(await file.path(), 'utf8');
        if (format === 'csv') expect(content.charCodeAt(0)).toBe(0xFEFF);
        expect(content).toContain('A record');
        expect(content).toContain('https://theme.test/s/a/item/1');
        if (format === 'json') expect(JSON.parse(content).records).toHaveLength(1);
    }
    await page.getByRole('button',{name:'Clear list',exact:true}).click();
    await expect(page.getByText('No saved records yet.',{exact:true})).toBeVisible();
    await page.getByRole('button',{name:'Undo clear',exact:true}).click();
    await expect(page.locator('[data-shortlist-list]')).toContainText('A record');
    await page.reload();
    await page.addScriptTag({path: themeScript('shortlist')});
    await expect(page.getByRole('button',{name:'Save record: A record',exact:true})).toHaveAttribute('aria-pressed','true');
});

test('desktop overflow switches to a usable drawer', async ({page}) => {
    await fixture(page,1280);
    await page.evaluate(() => {
        const menu = document.querySelector('.main-navigation .navigation');
        for (let i=0;i<14;i++) { const item=document.createElement('li'); const link=document.createElement('a'); link.href='#content'; link.textContent='Long navigation destination '+i; item.append(link); menu.append(item); }
        window.__dreClassifyNav();
    });
    await expect(page.locator('.main-header')).toHaveAttribute('data-nav','drawer');
    await page.getByRole('button',{name:'Open menu',exact:true}).click();
    await expect(page.getByRole('navigation',{name:'Mobile navigation'})).toBeVisible();
});

test('a wide menu remains in drawer mode when crossing the desktop breakpoint', async ({page}) => {
    await page.clock.install();
    await fixture(page,390,false);
    await page.locator('.main-navigation .navigation > li > a').evaluateAll(links => links.forEach(link => { link.textContent = 'Long section name '.repeat(12); }));
    await page.addScriptTag({path: themeScript('navigation')});
    await page.setViewportSize({width:1280,height:850});
    // Past the resize debounce, so the assertion sees the re-classified mode.
    await page.clock.runFor(200);
    await expect(page.locator('.main-header')).toHaveAttribute('data-nav','drawer');
    await expect(page.getByRole('button',{name:'Open menu',exact:true})).toBeVisible();
});

test('desktop panels open from the caret or the pointer, and Escape dismisses a hovered one', async ({page}) => {
    await fixture(page, 1280);
    const item = page.locator('.main-navigation .navigation > li.menu-item-has-children').first();
    const panel = item.locator('.nav-panel');
    const link = item.getByRole('link', {name: 'Research', exact: true});
    await expect(link).not.toHaveAttribute('aria-expanded', /.*/);

    // Tab onto the parent link: its panel stays shut.
    await link.focus();
    await expect(panel).toBeHidden();
    // The caret is the keyboard's way in.
    const caret = item.locator('.submenu-btn');
    await caret.focus();
    await page.keyboard.press('Enter');
    await expect(caret).toHaveAttribute('aria-expanded', 'true');
    await expect(panel).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(panel).toBeHidden();

    // Hover opens it; Escape hides it with the pointer still over it (WCAG 1.4.13).
    await expect(caret).toBeFocused();
    await link.hover();
    await expect(panel).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(panel).toBeHidden();
    await expect(item).not.toHaveClass(/\bopen\b/);
});

test('on a touch screen a tap on the caret opens the panel, and a second closes it', async ({browser}) => {
    const context = await browser.newContext({hasTouch: true, viewport: {width: 1280, height: 850}});
    const page = await context.newPage();
    await fixture(page, 1280);
    const item = page.locator('.main-navigation .navigation > li.menu-item-has-children').first();
    const caret = item.locator('.submenu-btn');
    await caret.tap();
    await expect(caret).toHaveAttribute('aria-expanded', 'true');
    await expect(item.locator('.nav-panel')).toBeVisible();
    await caret.tap();
    await expect(caret).toHaveAttribute('aria-expanded', 'false');
    await context.close();
});

test('a button that was only clicked does not pin the header; a field in use does', async ({page}) => {
    await fixture(page, 1280);
    await page.evaluate(() => {
        document.documentElement.classList.add('js'); // which reveals the theme toggle
        document.body.style.minHeight = '4000px';
    });
    const header = page.locator('.main-header');
    await page.locator('[data-theme-toggle]').click();
    await page.mouse.move(640, 700);
    await page.mouse.wheel(0, 900);
    await expect(header).toHaveClass(/is-scrolled-away/);
    await page.mouse.wheel(0, -900);
    await expect(header).not.toHaveClass(/is-scrolled-away/);

    // From the keyboard the same button is where the reader is.
    await page.locator('[data-theme-toggle]').focus();
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Tab');
    await page.mouse.wheel(0, 900);
    await expect.poll(() => page.evaluate(() => scrollY)).toBeGreaterThan(400);
    await expect(header).not.toHaveClass(/is-scrolled-away/);
});

test('the measured header height feeds the anchor offset', async ({page}) => {
    await fixture(page, 1280);
    await expect.poll(() => page.evaluate(() => {
        const height = Math.round(document.querySelector('.main-header').getBoundingClientRect().height);
        return document.documentElement.style.getPropertyValue('--header-height') === height + 'px';
    })).toBe(true);
    expect(await page.evaluate(() => document.documentElement.style.scrollPaddingTop)).toBe('');
    const offset = await page.evaluate(() => parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop));
    const header = await page.evaluate(() => document.querySelector('.main-header').getBoundingClientRect().height);
    expect(offset).toBeGreaterThan(header);
});
// The core search form's submit is a primary-filled button: its label takes
// the fill's contrast ink, which in dark mode is not the page surface.
test('the core search submit is labelled in the primary contrast ink, in both modes', async ({page}) => {
    await fixture(page, 1280);
    for (const mode of ['light', 'dark']) {
        const [ink, expected] = await page.evaluate(mode => {
            document.documentElement.dataset.theme = mode;
            document.body.dataset.theme = mode;
            const submit = document.querySelector('.main-header-search button[type="submit"]');
            const probe = document.createElement('span');
            probe.style.color = 'var(--primary-contrast)';
            submit.parentNode.append(probe);
            const result = [getComputedStyle(submit).color, getComputedStyle(probe).color];
            probe.remove();
            return result;
        }, mode);
        expect(ink, mode).toBe(expected);
    }
});

// The header's high-frequency controls keep compact glyphs inside 44px boxes
// (--size-control-lg, DESIGN-INTEGRATION.md). Measured as rendered, so a rule
// later in the cascade that shrinks a box fails here; the regex lint over the
// Sass source this replaces (scripts/check-touch-targets.mjs) could not see one.
// #45: the lockup's box must exist before its file does. The nightly
// Lighthouse run saw a 0×0 lockup grow to full size on load and push the
// search bar and the menu row (layout shift 0.16 on every desktop page).
for (const width of [390, 1280]) {
    test(`the lockup reserves its box before the image loads at ${width}`, async ({page}) => {
        await page.setViewportSize({width, height:850});
        const held = [];
        await routeFixture(page, html, (url, route) => {
            if (!/\/img\/africamultiple(-dark)?\.webp$/.test(url.pathname)) return false;
            held.push(route);
            return true;
        });
        await page.goto('https://theme.test/', {waitUntil:'domcontentloaded'});
        const logo = page.locator('.site-logo--light');
        const layout = () => page.evaluate(() => {
            const r = el => document.querySelector(el)?.getBoundingClientRect().toJSON();
            return {logo: r('.site-logo--light'), search: r('.main-header__search'), nav: r('.main-header__nav-row')};
        });
        await expect.poll(() => held.length).toBeGreaterThan(0);
        expect(await logo.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(false);
        const before = await layout();
        // The markup's 569×140 ratio at the CSS height.
        expect(before.logo.height).toBeGreaterThan(40);
        expect(Math.abs(before.logo.width / before.logo.height - 569 / 140)).toBeLessThan(0.05);
        const assetRoot = new URL('../../asset/img/', import.meta.url);
        for (const route of held) {
            const name = new URL(route.request().url()).pathname.split('/').pop();
            await route.fulfill({contentType:'image/webp', body: readFileSync(new URL(name, assetRoot))});
        }
        await expect.poll(() => logo.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
        const after = await layout();
        for (const key of ['logo', 'search', 'nav']) {
            if (!before[key] || before[key].width === 0) continue; // hidden at this width
            expect(after[key], key).toEqual(before[key]);
        }
    });
}

const TOUCH = 44;
async function box(locator) {
    await expect(locator).toBeVisible();
    return locator.boundingBox();
}
for (const width of [320, 390, 1280]) {
    test(`header controls are 44px touch targets at ${width}`, async ({page}) => {
        await fixture(page, width);
        // As a real page: html.js (the layout's head script), and the install
        // button revealed, as the browser's install offer does.
        await page.evaluate(() => {
            document.documentElement.classList.add('js');
            document.querySelector('[data-pwa-install]').hidden = false;
        });
        const targets = {
            'theme toggle': page.locator('[data-theme-toggle]'),
            'install button': page.locator('[data-pwa-install]'),
        };
        if (width < 1200) {
            targets['menu toggle'] = page.locator('.main-navigation__toggle');
            targets['search toggle'] = page.locator('.core-search.d-xl-none .main-search-button');
        }
        for (const [name, locator] of Object.entries(targets)) {
            const {width: w, height: h} = await box(locator);
            // Rounded: Firefox can lay 2.75rem out a hair under 44px.
            expect(Math.round(w), `${name} width`).toBeGreaterThanOrEqual(TOUCH);
            expect(Math.round(h), `${name} height`).toBeGreaterThanOrEqual(TOUCH);
        }
        if (width < 1200) {
            // The larger target keeps the compact hamburger glyph.
            const bars = await box(page.locator('.main-navigation__toggle span').first());
            expect(bars.width).toBe(35);
        }
    });
}
// With DRE Search, the mobile field drops below the header row; its
// suggestions start below the 44px field and the gaps either side of it.
test('the mobile DRE Search suggestions clear the 44px field', async ({page}) => {
    await page.setViewportSize({width: 390, height: 850});
    await routeFixture(page, renderFixture('header', '--dre-search-bar'));
    await page.goto('https://theme.test/');
    const [offset, gap] = await page.evaluate(() => {
        const bar = document.querySelector('.main-header__search-bar.d-xl-none');
        const probe = (height) => {
            const el = document.createElement('div');
            el.style.cssText = `position:absolute;visibility:hidden;height:${height}`;
            bar.append(el);
            const px = el.getBoundingClientRect().height;
            el.remove();
            return px;
        };
        return [probe('var(--dre-search-bar-suggest-offset)'), probe('var(--space-2)')];
    });
    expect(gap).toBeGreaterThan(0);
    expect(offset).toBe(TOUCH + 2 * gap);
});

const languagesHtml = renderFixture('header', '--languages').replace('<html lang="en">', '<html lang="en" class="js">');
async function languagesFixture(page, width) {
    await page.setViewportSize({width, height:850});
    await routeFixture(page, languagesHtml);
    await page.goto('https://theme.test/s/a/page/research?q=old');
    await page.addScriptTag({path: themeScript('navigation')});
    await page.addScriptTag({path: themeScript('script')});
    await page.addScriptTag({path: themeScript('language-switcher')});
}
test('a site without translations has no language switcher', async ({page}) => {
    await fixture(page, 1280);
    await expect(page.locator('.language-switcher')).toHaveCount(0);
});
test('the header offers the page in the other language, with the search now in the address', async ({page}) => {
    await languagesFixture(page, 1280);
    const toggle = page.getByRole('button', {name:'Language EN', exact:true});
    const french = page.getByRole('list', {name:'Available languages'}).getByRole('link', {name:'Français', exact:true});
    await expect(french).toBeHidden();
    await toggle.click();
    await expect(french).toBeVisible();
    const results = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();
    expect(results.violations).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(french).toBeHidden();
    await expect(toggle).toBeFocused();
    await page.evaluate(() => history.replaceState(null, '', '?q=new'));
    await toggle.click();
    await french.click();
    await expect(page).toHaveURL('https://theme.test/s/a-fr/page/research?q=new');
});
test('on a small screen the drawer carries the languages, within reach of the keyboard', async ({page}) => {
    await languagesFixture(page, 320);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
    await expect(page.getByRole('button', {name:'Language EN', exact:true})).toBeHidden();
    await page.getByRole('button', {name:'Open menu', exact:true}).click();
    const french = page.getByRole('navigation', {name:'Mobile navigation'}).getByRole('link', {name:'Français', exact:true});
    await expect(french).toBeVisible();
    await expect(french).not.toBeFocused();
    // The drawer slides in: two Tabs a millisecond apart, which only a script
    // can send, leave it in WebKit while its menu is still on the way.
    await page.locator('#menu-drawer').evaluate((drawer) => Promise.all(drawer.getAnimations({subtree:true}).map((animation) => animation.finished)));
    await page.keyboard.press('Tab');
    await expect(french).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('navigation', {name:'Mobile navigation'}).getByRole('link', {name:'Research', exact:true})).toBeFocused();
    // Past the last link the focus comes round to the languages again.
    const reached = () => french.evaluate(node => node === document.activeElement);
    for (let tabs = 0; tabs < 8 && !await reached(); tabs++) await page.keyboard.press('Tab');
    await expect(french).toBeFocused();
});
test('without JavaScript the languages show as links in the header', async ({browser}) => {
    const context = await browser.newContext({javaScriptEnabled:false, viewport:{width:1280,height:850}});
    const page = await context.newPage();
    await routeFixture(page, renderFixture('header', '--languages'));
    await page.goto('https://theme.test/');
    await expect(page.locator('.main-header__utilities').getByRole('link', {name:'Français', exact:true})).toBeVisible();
    await context.close();
});
test('reduced motion suppresses mobile drawer and submenu slide transitions', async ({page}) => {
    await page.emulateMedia({reducedMotion: 'reduce'});
    await fixture(page, 390);
    const durations = await page.evaluate(() => ['#menu-drawer', '#menu-clones'].map(sel => getComputedStyle(document.querySelector(sel)).transitionDuration));
    expect(durations).toEqual(['0s', '0s']);
});
test('stepping back in the mobile drawer does not leave .expanded on #menu-backer', async ({page}) => {
    await fixture(page, 390);
    await page.getByRole('button', {name: 'Open menu', exact: true}).click();
    await page.getByRole('navigation', {name: 'Mobile navigation'}).getByRole('link', {name: 'Research', exact: true}).click();
    await page.locator('#menu-backer').click();
    await expect(page.locator('#menu-backer')).not.toHaveClass(/\bexpanded\b/);
});
