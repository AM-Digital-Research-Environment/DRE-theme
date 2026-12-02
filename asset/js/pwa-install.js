/**
 * PWA install — a quiet, browser-gated "Install app" affordance.
 *
 * There is NO auto-popup. The header install button ships hidden ([hidden]) and
 * is revealed only when the browser can actually install the site — i.e. when it
 * fires `beforeinstallprompt` (Chrome/Edge/Android), or when we detect iOS
 * Safari, which has no such event and installs via the Share sheet instead.
 *
 * This module also builds the site's manifest at runtime:
 *   - It reads a per-site manifest from a JSON island in <head>, rewrites its
 *     start_url / scope / id / icon URLs to ABSOLUTE, and attaches it as a
 *     same-origin `blob:` URL. A `data:` manifest has an opaque origin, so Chrome
 *     rejects its start_url/scope; a static .webmanifest can't carry per-site
 *     values and a theme can't register an Omeka route — so a runtime blob is the
 *     right tool. Relative URLs must be absolutised first: a blob: URL resolves
 *     relative references against its own opaque path, not against the site.
 *
 * Install flow:
 *   - `beforeinstallprompt` → preventDefault() (kills the browser's mini-infobar),
 *     stash the event, reveal the button. Click → prompt(). Hide on dismissal until the next event,
 *     hide on `appinstalled`, and stay hidden when already in standalone mode.
 *   - iOS Safari → reveal the same button; click toggles a dismissible
 *     "Share → Add to Home Screen" hint (Esc / outside click / focus leaving /
 *     re-click closes).
 *
 * Vanilla, loaded deferred at body end after utils.js (window.DREUtils). No service worker
 * (see docs/PWA.md for why the manifest alone is enough for installability).
 */
(function () {
    'use strict';

    const MANIFEST_ISLAND_ID = 'dre-pwa-manifest';
    const BUTTON_SELECTOR = '[data-pwa-install]';

    let deferredPrompt = null; // the captured beforeinstallprompt event
    let button = null;
    let hint = null;           // the iOS "Add to Home Screen" popover, when open

    // -- Display-mode: is the site already running as an installed app? --------
    function isStandalone() {
        return window.matchMedia?.('(display-mode: standalone)').matches === true
            || window.navigator.standalone === true; // iOS Safari's own flag
    }

    function absolutize(url) {
        try {
            return new URL(url, document.baseURI).href;
        } catch {
            return url;
        }
    }

    // -- Runtime manifest: absolutise, then attach as a same-origin blob URL. ---
    function attachManifest() {
        const island = document.getElementById(MANIFEST_ISLAND_ID);
        if (!island) {
            return;
        }
        let manifest;
        try {
            manifest = JSON.parse(island.textContent);
        } catch {
            return;
        }

        // Every URL-bearing field must be absolute BEFORE we blob-ify the JSON,
        // or the browser will resolve it against `blob:…/<uuid>` and reject it.
        const absolutizeIcons = (icons) => {
            if (!Array.isArray(icons)) return;
            icons.forEach((icon) => {
                if (icon?.src) {
                    icon.src = absolutize(icon.src);
                }
            });
        };
        ['start_url', 'scope', 'id'].forEach((key) => {
            if (manifest[key]) {
                manifest[key] = absolutize(manifest[key]);
            }
        });
        absolutizeIcons(manifest.icons);
        if (Array.isArray(manifest.shortcuts)) {
            manifest.shortcuts.forEach((shortcut) => {
                if (shortcut?.url) {
                    shortcut.url = absolutize(shortcut.url);
                }
                absolutizeIcons(shortcut?.icons);
            });
        }

        let href;
        try {
            href = URL.createObjectURL(new Blob([JSON.stringify(manifest)], { type: 'application/manifest+json' }));
        } catch {
            return; // No manifest link; the install button below still wires up.
        }
        let link = document.querySelector('link[rel="manifest"]');
        if (!link) {
            link = document.createElement('link');
            link.rel = 'manifest';
            document.head.appendChild(link);
        }
        link.href = href;
    }

    // -- Button visibility -----------------------------------------------------
    function showButton() {
        if (!button || isStandalone()) {
            return;
        }
        button.hidden = false;
    }

    function hideButton() {
        if (button) {
            button.hidden = true;
        }
        closeHint();
    }

    // -- Native install (Chrome / Edge / Android) ------------------------------
    function onBeforeInstallPrompt(event) {
        event.preventDefault(); // suppress the browser's own install mini-infobar
        deferredPrompt = event;
        showButton();
    }

    function nativeInstall() {
        if (!deferredPrompt) {
            return;
        }
        const promptEvent = deferredPrompt;
        deferredPrompt = null; // a beforeinstallprompt event is single-use
        hideButton();
        Promise.resolve().then(() => promptEvent.prompt())
            .then(() => promptEvent.userChoice)
            .catch(() => { /* A consumed or rejected prompt requires a new event. */ });
    }

    // -- iOS detection ---------------------------------------------------------
    function isIOS() {
        const ua = window.navigator.userAgent;
        return /iP(hone|ad|od)/.test(ua)
            // iPadOS 13+ masquerades as desktop Safari; disambiguate by touch.
            || (/Macintosh/.test(ua) && 'ontouchend' in document);
    }

    function isIOSSafari() {
        const ua = window.navigator.userAgent;
        // Exclude the in-app browsers (Chrome/Firefox/Edge/Opera on iOS) — they
        // can't "Add to Home Screen", so the hint would mislead.
        return isIOS() && /Safari/.test(ua) && !/(CriOS|FxiOS|EdgiOS|OPiOS|GSA)/.test(ua);
    }

    // -- iOS "Add to Home Screen" hint popover ---------------------------------
    // The iOS share glyph (square with an upward arrow) so the copy is obvious.
    const SHARE_ICON = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" '
        + 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" '
        + 'aria-hidden="true"><path d="M12 3v13"/><path d="m7 8 5-5 5 5"/>'
        + '<path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg>';

    function openHint() {
        if (!button) {
            return;
        }
        const anchor = button.closest('.main-header__utilities') || button.parentNode;
        hint = document.createElement('div');
        hint.className = 'pwa-install__hint';
        hint.setAttribute('role', 'dialog');
        hint.setAttribute('aria-label', button.getAttribute('aria-label') || 'Install app');

        const row = document.createElement('p');
        row.className = 'pwa-install__hint-text';
        // Message text comes from a template data-attribute (a translated string,
        // author-controlled). Use a share-icon prefix + a text node — never inject
        // the message as HTML.
        const iconSpan = document.createElement('span');
        iconSpan.className = 'pwa-install__hint-icon';
        iconSpan.innerHTML = SHARE_ICON; // static, trusted markup
        row.appendChild(iconSpan);
        row.appendChild(document.createTextNode(
            button.getAttribute('data-pwa-hint')
            || 'To install, tap the Share button, then “Add to Home Screen”.'
        ));

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'pwa-install__hint-close';
        close.setAttribute('aria-label', button.getAttribute('data-pwa-hint-dismiss') || 'Dismiss');
        close.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" '
            + 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" '
            + 'aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
        close.addEventListener('click', () => {
            closeHint();
            button.focus();
        });

        hint.appendChild(close);
        hint.appendChild(row);
        // Straight after its button, so Tab from the button reaches Dismiss
        // before any other header control (whose focus would close the hint).
        // Absolutely positioned against the utilities cluster either way.
        if (button.parentNode === anchor) {
            button.after(hint);
        } else {
            anchor.appendChild(hint);
        }
        button.setAttribute('aria-expanded', 'true');
        // A dialog takes focus: a keyboard or screen-reader user lands on its
        // one control and hears its name; Escape or Dismiss returns to the button.
        close.focus();

        document.addEventListener('keydown', onHintKeydown, true);
        document.addEventListener('click', onDocumentClick, true);
        document.addEventListener('focusin', onDocumentFocusIn, true);
    }

    function closeHint() {
        if (!hint) {
            return;
        }
        hint.remove();
        hint = null;
        if (button) {
            button.setAttribute('aria-expanded', 'false');
        }
        document.removeEventListener('keydown', onHintKeydown, true);
        document.removeEventListener('click', onDocumentClick, true);
        document.removeEventListener('focusin', onDocumentFocusIn, true);
    }

    function toggleHint() {
        if (hint) {
            closeHint();
        } else {
            openHint();
        }
    }

    function onHintKeydown(event) {
        if (event.key === 'Escape') {
            closeHint();
            button?.focus();
        }
    }

    function onDocumentClick(event) {
        if (!hint) {
            return;
        }
        // Ignore clicks on the hint itself or the button (the button toggles it).
        if (event.target?.closest?.('.pwa-install__hint') || event.target?.closest?.(BUTTON_SELECTOR)) {
            return;
        }
        closeHint();
    }

    // Keyboard focus leaving the hint and its button closes it, as a click
    // outside does: a popover left open behind the focus is one nobody sees.
    function onDocumentFocusIn(event) {
        if (!hint || hint.contains(event.target) || event.target === button) {
            return;
        }
        closeHint();
    }

    // -- Button click: native prompt when available, else the iOS hint ---------
    function onButtonClick(event) {
        event.preventDefault();
        if (deferredPrompt) {
            nativeInstall();
        } else if (isIOSSafari()) {
            toggleHint();
        }
        // Otherwise there's nothing to install right now — stay quiet.
    }

    function init() {
        button = document.querySelector(BUTTON_SELECTOR);

        // Attach the manifest even in standalone mode — harmless, and keeps the
        // installed app's metadata correct — but never show the install button.
        attachManifest();

        if (isStandalone()) {
            hideButton();
            return;
        }

        window.addEventListener('beforeinstallprompt', onBeforeInstallPrompt);
        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;
            hideButton();
        });

        if (button) {
            button.addEventListener('click', onButtonClick);
            // iOS Safari never fires beforeinstallprompt, so reveal the button up
            // front there; the click shows the Share-sheet hint.
            if (isIOSSafari()) {
                // Only here is the button a disclosure (of the hint), so only
                // here does it carry the state.
                button.setAttribute('aria-expanded', 'false');
                showButton();
            }
        }
    }

    window.DREUtils.onReady(init);
})();
