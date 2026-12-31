/**
 * Theme-reactive Mirador.
 *
 * The Mirador module (Daniel-KM/Omeka-S-module-Mirador, v3.4.x) ships Mirador 4
 * as an ES module and, on window 'load', initialises each viewer with
 * `window.miradors[id] = Mirador.viewer(config, plugins)` — leaving the live
 * viewer, including its Redux `store`, in `window.miradors`. Mirador keeps its
 * active Material-UI theme in that store (`config.selectedTheme`, choosing from
 * `config.themes.{light,dark}`), so we flip it to follow the site's light/dark
 * toggle, through the same window.DRETokens bridge the chart modules use
 * (DESIGN.md §4, §9).
 *
 * How the flip is dispatched (verified against the live viewer): the module
 * binds Mirador as a *module-local* ESM import, so there is **no
 * `window.Mirador`**, and Mirador 4's package exports **no `actions`** namespace
 * — neither the global nor the action creator that Mirador 3 exposed exists. So
 * we dispatch the updateConfig action as a plain object directly on the store
 * (`{ type: 'mirador/UPDATE_CONFIG', config: { selectedTheme } }`); the type is
 * stable and the config reducer deep-merges it, re-rendering the MUI theme.
 *
 * Branding (the forest-dark / warm-stone palettes for `themes.light` /
 * `themes.dark`) lives in the Mirador module's site-settings JSON — see
 * DESIGN.md §8 "Mirador". This file only switches *which* theme is active, so it
 * stays brand-agnostic and needs no rebuild when the palette is tuned.
 *
 * It also takes the viewer's own hidden <h1> ("Mirador viewer") down a level:
 * the page's one level-one heading is the record's title. And it gives the
 * wheel back to the page, which the viewer otherwise keeps for zooming.
 *
 * Loaded deferred in <head> (resource-page-block-layout/mirador.phtml), after
 * dre-token-bridge.js and before the body's utils.js, so it uses DRETokens and
 * not DREUtils.
 *
 * Fully defensive: every access is guarded, so if the module/global shape ever
 * changes the script simply no-ops and Mirador keeps its configured theme — it
 * never throws into the page.
 */
(function () {
    'use strict';

    // Mirador's updateConfig action type (stable across Mirador 3 and 4).
    const UPDATE_CONFIG = 'mirador/UPDATE_CONFIG';
    const appliedThemes = new WeakMap();

    const themeOf = (dark) => (dark ? 'dark' : 'light');
    const currentTheme = () => themeOf(window.DRETokens
        ? window.DRETokens.isDark()
        : document.body.getAttribute('data-theme') === 'dark');

    // Push the active theme into one viewer instance via its Redux store.
    function applyToViewer(viewer, theme) {
        const store = viewer?.store;
        if (typeof store?.dispatch !== 'function') {
            return;
        }
        if (appliedThemes.get(store) === theme) return;
        try {
            store.dispatch({ type: UPDATE_CONFIG, config: { selectedTheme: theme } });
            appliedThemes.set(store, theme);
        } catch {
            /* leave Mirador's own theme in place */
        }
    }

    function applyToAll(theme) {
        Object.values(window.miradors || {}).forEach((viewer) => applyToViewer(viewer, theme));
    }

    // Mirador offers no setting for it. True once every viewer's has been met.
    function demoteHeadings() {
        const ids = Object.keys(window.miradors || {});
        return ids.filter((id) => {
            const headings = document.getElementById(id)?.querySelectorAll('h1') ?? [];
            headings.forEach((heading) => heading.setAttribute('aria-level', '2'));
            return headings.length > 0;
        }).length === ids.length;
    }

    // OpenSeadragon zooms on every turn of the wheel, so a page being scrolled
    // stopped at the viewer. As on the site's maps, the wheel is the page's
    // unless Ctrl or Cmd is held; in full screen there is no page to scroll.
    const freed = new WeakSet();
    function freeWheel() {
        Object.keys(window.miradors || {}).forEach((id) => {
            const container = document.getElementById(id);
            if (!container || freed.has(container)) return;
            freed.add(container);
            container.addEventListener('wheel', (event) => {
                if (!event.ctrlKey && !event.metaKey && !document.fullscreenElement) {
                    event.stopPropagation();
                }
            }, { capture: true, passive: true });
        });
    }

    // A viewer is ready once the module has reassigned its config object to the
    // Mirador.viewer() return value, which exposes `.store`.
    function viewersReady() {
        const viewers = Object.values(window.miradors || {});
        return viewers.length > 0 && viewers.every((viewer) => viewer?.store);
    }

    // The loader instantiates viewers on window 'load' and Mirador mounts
    // asynchronously, so poll briefly for the store rather than racing it.
    let tries = 0;
    const MAX_TRIES = 100; // ~15s at 150ms
    function syncWhenReady() {
        applyToAll(currentTheme());
        freeWheel();
        const settled = demoteHeadings() && viewersReady();
        if (!settled && tries++ < MAX_TRIES) {
            window.setTimeout(syncWhenReady, 150);
        }
    }

    // Follow later light/dark toggles.
    window.DRETokens?.onThemeChange((dark) => applyToAll(themeOf(dark)));

    if (document.readyState === 'complete') {
        syncWhenReady();
    } else {
        window.addEventListener('load', syncWhenReady, { once: true });
    }
})();
