import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';
import { themeScript } from '../support/theme-script.mjs';

const source = (name) => readFileSync(new URL('../../' + themeScript(name), import.meta.url), 'utf8');

/** The switcher as view/common/language-switcher.phtml renders it. */
function fixture() {
    const dom = new JSDOM(`<!doctype html><html class="js"><body>
        <div class="language-switcher" data-language-switcher>
            <button type="button" aria-expanded="false" data-language-toggle>EN</button>
            <ul><li><span aria-current="true">English</span></li>
                <li><a id="same" href="/s/amira-fr/dre-search?q=old" data-language-keep>Français</a></li>
                <li><a id="home" href="/s/amira-de/">Deutsch</a></li></ul>
        </div>
        <a id="outside" href="#x">Elsewhere</a>
    </body></html>`, { url: 'https://example.test/s/amira/dre-search?q=old', runScripts: 'outside-only' });
    const w = dom.window;
    w.eval(source('utils'));
    w.eval(source('language-switcher'));
    if (w.document.readyState === 'loading') w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
    const $ = (selector) => w.document.querySelector(selector);
    // jsdom does not navigate; the default action is only noise here.
    w.document.addEventListener('click', (event) => event.preventDefault());
    return { w, $, toggle: $('[data-language-toggle]'), open: () => $('[data-language-toggle]').getAttribute('aria-expanded') };
}

test('the button opens and closes the list', () => {
    const { toggle, open } = fixture();
    toggle.click();
    assert.equal(open(), 'true');
    toggle.click();
    assert.equal(open(), 'false');
});

test('Escape closes the list and returns focus; a click or focus outside closes it', () => {
    const { w, $, toggle, open } = fixture();
    toggle.click();
    $('#same').focus();
    $('#same').dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    assert.equal(open(), 'false');
    assert.equal(w.document.activeElement, toggle);
    toggle.click();
    $('#outside').click();
    assert.equal(open(), 'false');
    toggle.click();
    $('#same').focus();
    $('#outside').focus();
    assert.equal(open(), 'false');
});

test('a link to the same page takes the search now in the address, however it is opened', () => {
    for (const type of ['click', 'auxclick', 'contextmenu']) {
        const { w, $ } = fixture();
        w.history.replaceState(null, '', '/s/amira/dre-search?q=new&f.type_s=Map#results');
        for (const id of ['#same', '#home']) $(id).dispatchEvent(new w.MouseEvent(type, { bubbles: true, cancelable: true }));
        assert.equal($('#same').getAttribute('href'), 'https://example.test/s/amira-fr/dre-search?q=new&f.type_s=Map#results', type);
        assert.equal($('#home').getAttribute('href'), '/s/amira-de/', 'a home page keeps its own address');
    }
});
