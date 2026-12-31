/**
 * navigation.js — primary navigation.
 *
 * Two behaviours share this file:
 *   • Desktop  — the mega-dropdown panels emitted by common/nav-menu.phtml
 *     (hover-intent open, a caret <button> per parent as the disclosure,
 *     focus-out and Escape close).
 *   • Mobile   — the sliding menu drawer: the menu is cloned into
 *     #menu-clones, and each level slides in with a focus trap.
 *
 * Everything is scoped inside this IIFE. It previously declared eleven bare
 * `let` bindings and eight top-level `function`s, putting names as generic as
 * `closeMenuDrawer` and `trapFocus` on the global object where any module could
 * collide with them.
 *
 * Cross-file contract (all optional — each is feature-detected):
 *   • `window.__dreClassifyNav`  — set by nav-mode.js, which common/header.phtml
 *     inlines so that it classifies inline-vs-drawer before first paint.
 *   • `data-label-close` / `data-label-previous` on `#menu-backer` — the
 *     translated labels for the drawer's back control (common/menu-drawer.phtml).
 *   • `data-label-open` / `data-label-close` on `.main-navigation__toggle` and
 *     `data-submenu-label` on `.main-navigation` — translated strings from the
 *     server (these used to be hardcoded English here).
 */
(function () {
    'use strict';

    const SUBMENU_CLOSE_DELAY = 180; // hover-intent grace period, ms
    const NAV_MODE_DEBOUNCE = 80;    // resize settle, ms

    // Drawer state, shared by the functions below.
    let header = null;
    let navigationInDrawer = null;
    let toggle = null;
    let toggleSrText = null;
    let drawer = null;
    let backer = null;
    let clones = null;
    let expandedTargets = [];
    let cleanupTrap = null;

    // Translated labels resolved from the DOM at init (see contract above).
    const labels = {
        open: 'Open menu',
        close: 'Close menu',
        submenu: 'Show submenu for “%s”',
        backerClose: '',
        backerPrevious: '',
    };

    // ---------------------------------------------------------------- focus

    function getFocusableElements(container) {
        return Array.from(container.querySelectorAll(
            // The drawer's list of languages only: the header's own switcher is
            // hidden here, and a trap that comes round to it goes nowhere.
            '.main-navigation__toggle, #menu-backer, .language-switcher--list a, .in-viewport > li > a'
        )).filter(el => el.tabIndex >= 0 && !el.inert && el.getAttribute('aria-hidden') !== 'true');
    }

    function trapFocus(container) {
        function handleKey(e) {
            const focusable = getFocusableElements(container); // recalculate dynamically
            if (!focusable.length) {
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (e.key === 'Tab') {
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }

            if (e.key === 'Escape') {
                e.preventDefault();
                closeMenuDrawer();
            }
        }

        document.addEventListener('keydown', handleKey);
        return () => document.removeEventListener('keydown', handleKey);
    }

    function releaseTrap() {
        if (typeof cleanupTrap === 'function') {
            cleanupTrap();
            cleanupTrap = null;
        }
    }

    // ---------------------------------------------------------------- drawer

    // A drawer parent's link does not navigate: it slides its sub-level in, so
    // it states whether that level is showing. The menus are cloned into the
    // drawer before the desktop ARIA below exists, so the drawer sets its own.
    function setDrawerExpanded(item, expanded) {
        item.querySelector(':scope > a')?.setAttribute('aria-expanded', String(expanded));
    }

    function setFocusableToElementsInViewPort() {
        if (!navigationInDrawer || !drawer) {
            return;
        }

        navigationInDrawer.querySelectorAll('a').forEach((item) => {
            item.tabIndex = -1;
            item.inert = true;
            item.setAttribute('aria-hidden', 'true');
        });

        drawer.querySelectorAll('.in-viewport > li > a').forEach((item) => {
            item.tabIndex = 0;
            item.inert = false;
            item.removeAttribute('aria-hidden');
        });

        // Guarded: an empty panel would previously throw here and abort the
        // whole open/expand sequence mid-way.
        const firstLink = drawer.querySelector('.in-viewport > li:first-child > a');
        if (firstLink) {
            firstLink.focus();
        }
    }

    function backerContext() {
        if (!backer) {
            return;
        }
        const atRoot = expandedTargets.length === 0;
        const text = atRoot ? labels.backerClose : labels.backerPrevious;

        backer.textContent = text;
        backer.setAttribute('title', text);

        if (atRoot) {
            backer.removeAttribute('aria-label');
            backer.setAttribute('aria-hidden', 'true');
            backer.tabIndex = -1;
        } else {
            backer.setAttribute('aria-label', text);
            backer.removeAttribute('aria-hidden');
            backer.tabIndex = 0;
        }
    }

    function slideMenus() {
        backerContext();
        clones.style.transform = 'translateX( -' + (100 * expandedTargets.length) + '% )';
    }

    function scrollMenuToTop() {
        if (drawer) {
            drawer.scrollTo(0, 0);
        }
    }

    function openMenuDrawer() {
        backerContext();
        drawer.querySelectorAll('a').forEach((item) => {
            item.tabIndex = 0;
        });
        document.body.classList.add('menu-drawer-toggled');
        drawer.classList.add('toggled');
        drawer.removeAttribute('aria-hidden');
        drawer.removeAttribute('inert');
        toggle.classList.add('open');

        // Not onto a language link: that would put the drawer's first stop on
        // leaving the page rather than on its menu.
        const first = getFocusableElements(drawer).find((el) => !el.closest('.language-switcher'));
        if (first) {
            first.focus();
        }

        navigationInDrawer = drawer.querySelector('.navigation');
        if (navigationInDrawer) {
            navigationInDrawer.classList.add('in-viewport');
            setFocusableToElementsInViewPort();
        }

        releaseTrap();
        cleanupTrap = trapFocus(header);
    }

    function closeMenuDrawer(restoreFocus = true) {
        expandedTargets = [];

        drawer.querySelectorAll('.expanded').forEach((item) => {
            item.classList.remove('expanded');
            setDrawerExpanded(item, false);
        });
        drawer.querySelectorAll('.in-viewport').forEach((item) => item.classList.remove('in-viewport'));
        drawer.querySelectorAll('a').forEach((item) => {
            item.tabIndex = -1;
        });

        clones.style.transform = 'none';

        document.body.classList.remove('menu-drawer-toggled');
        drawer.classList.remove('toggled');
        drawer.setAttribute('aria-hidden', 'true');
        drawer.setAttribute('inert', '');
        toggle.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        if (toggleSrText) {
            toggleSrText.textContent = labels.open;
        }
        if (restoreFocus) toggle.focus();

        releaseTrap();
    }

    function toggleMenu() {
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!expanded));

        if (toggleSrText) {
            toggleSrText.textContent = expanded ? labels.open : labels.close;
        }

        if (expanded) {
            closeMenuDrawer();
        } else {
            openMenuDrawer();
        }
    }

    // ------------------------------------------------------------ desktop

    // Every desktop panel, so that one Escape can dismiss a panel the pointer
    // opened while keyboard focus is elsewhere (WCAG 1.4.13).
    const desktopPanels = [];

    function wireDesktopSubmenu(item, itemButton) {
        let closeTimer = null;

        // The caret button is the disclosure, so it alone carries
        // aria-expanded: the parent link still navigates, and a link announced
        // as expandable that goes to a page instead misleads.
        const openSubmenu = () => {
            clearTimeout(closeTimer);
            item.classList.add('open');
            itemButton.setAttribute('aria-expanded', 'true');
        };

        const closeSubmenu = () => {
            clearTimeout(closeTimer);
            item.classList.remove('open');
            itemButton.setAttribute('aria-expanded', 'false');
        };
        desktopPanels.push({ item, itemButton, closeSubmenu });

        // Hover-intent: open immediately on enter, but defer closing so the
        // pointer can travel from the label into the panel without it snapping
        // shut. pointerenter/pointerleave (unlike pointerover/out) don't fire on
        // inner-element transitions, so there's no flicker. Not for touch,
        // which "enters" on the tap itself: the panel would open just before
        // the tap's click on the caret closed it again. The pointer works
        // through this .open class only: the stylesheet's :hover fallback is
        // off once the script is ready, or Escape could not hide a hovered panel.
        item.addEventListener('pointerenter', (event) => {
            if (event.pointerType !== 'touch') openSubmenu();
        });
        item.addEventListener('pointerleave', (event) => {
            if (event.pointerType === 'touch') return;
            clearTimeout(closeTimer);
            closeTimer = setTimeout(() => {
                // A keyboard user working in the panel keeps it when the
                // pointer merely passes over and away.
                if (!item.querySelector(':focus-visible')) closeSubmenu();
            }, SUBMENU_CLOSE_DELAY);
        });

        // Focus alone never opens a panel, or Tab would walk a keyboard user
        // through every one of them: the caret (or the pointer) opens it, and
        // focus leaving an open panel closes it.
        item.addEventListener('focusout', () => {
            // Wait a tick to let focus settle before deciding to close.
            requestAnimationFrame(() => {
                if (!item.contains(document.activeElement)) {
                    closeSubmenu();
                }
            });
        });

        itemButton.addEventListener('click', (event) => {
            event.preventDefault();
            if (item.classList.contains('open')) {
                closeSubmenu();
            } else {
                openSubmenu();
            }
        });
    }

    /** Build the caret toggle as DOM, not an HTML string. */
    function buildSubmenuButton(parentLabel) {
        const button = document.createElement('button');
        button.className = 'submenu-btn';
        button.type = 'button';

        const outer = document.createElement('span');
        const srText = document.createElement('span');
        srText.className = 'screen-reader-text';
        // textContent, not innerHTML — the label comes from site nav config and
        // was previously concatenated into an insertAdjacentHTML string.
        // A function replacer: a label holding `$&` or `$'` is text, not a
        // replacement pattern.
        srText.textContent = labels.submenu.replace('%s', () => parentLabel);

        outer.appendChild(srText);
        button.appendChild(outer);
        return button;
    }

    // ---------------------------------------------------------------- init

    function init() {
        const collection = document.querySelectorAll('.main-navigation');
        toggle = document.querySelector('.main-navigation__toggle');

        // Bail BEFORE touching anything. The original read
        // `toggle.querySelector('.sr-only')` three lines above this guard, so a
        // missing toggle threw and killed the whole handler.
        if (!collection.length || !toggle) {
            return;
        }

        header = document.querySelector('.main-header__main-bar');
        drawer = document.getElementById('menu-drawer');
        backer = document.getElementById('menu-backer');
        clones = document.getElementById('menu-clones');

        if (!header || !drawer || !backer || !clones) {
            return;
        }

        toggleSrText = toggle.querySelector('.sr-only');

        // Resolve translated labels from the server-rendered DOM.
        labels.open = toggle.dataset.labelOpen || labels.open;
        labels.close = toggle.dataset.labelClose || labels.close;
        const navEl = collection[0];
        labels.submenu = navEl.dataset.submenuLabel || labels.submenu;
        const backerLabels = document.getElementById('menu-backer')?.dataset || {};
        labels.backerClose = backerLabels.labelClose || 'Close';
        labels.backerPrevious = backerLabels.labelPrevious || 'All sections';

        // <button> already activates on Enter/Space and fires click, so no
        // keydown handler is needed (the old one duplicated native behaviour).
        toggle.addEventListener('click', toggleMenu);

        // Reverse so .main-navigation renders first in the drawer.
        Array.prototype.slice.call(collection).reverse().forEach((container) => {
            const menu = container.querySelector('ul');
            if (!menu) {
                return;
            }

            menu.querySelectorAll('li').forEach((item) => {
                for (const child of item.children) {
                    if (child.tagName === 'UL') {
                        item.classList.add('menu-item-has-children');
                    }
                }
            });

            clones.appendChild(menu.cloneNode(true));

            if (menu.className.indexOf('nav-menu') === -1) {
                menu.className += ' nav-menu';
            }
        });

        document
            .querySelectorAll('.main-navigation .nav-menu > li.menu-item-has-children')
            .forEach((item, index) => {
                const itemLink = item.querySelector('a');
                const itemSubmenu = item.querySelector('ul');
                if (!itemLink || !itemSubmenu) {
                    return;
                }

                const itemButton = buildSubmenuButton(itemLink.textContent.trim());
                itemLink.insertAdjacentElement('afterend', itemButton);

                itemSubmenu.id = itemSubmenu.id || 'primary-submenu-' + index;
                itemButton.setAttribute('aria-controls', itemSubmenu.id);
                itemButton.setAttribute('aria-expanded', 'false');

                wireDesktopSubmenu(item, itemButton);
            });

        // Escape closes whichever panel is open, wherever focus is: a panel the
        // pointer opened must be dismissible without moving the pointer. Focus
        // inside the closing panel returns to its caret.
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') {
                return;
            }
            desktopPanels.forEach(({ item, itemButton, closeSubmenu }) => {
                if (!item.classList.contains('open')) {
                    return;
                }
                if (item.contains(document.activeElement)) {
                    itemButton.focus();
                }
                closeSubmenu();
            });
        });

        clones.querySelectorAll('*').forEach((item) => {
            if (item.id) {
                item.id = item.id + '-drawer';
            }
        });

        drawer.querySelectorAll('.menu-item-has-children').forEach((item, index) => {
            const ul = item.querySelector('ul');
            if (ul) {
                const submenuHeader = document.createElement('li');
                submenuHeader.setAttribute('class', 'menu-header');
                const parentLink = item.querySelector(':scope > a');
                if (parentLink) submenuHeader.appendChild(parentLink.cloneNode(true));
                ul.prepend(submenuHeader);
            }

            // After the header copy above, which is a plain link to the page.
            const opener = item.querySelector(':scope > a');
            if (opener && ul) {
                ul.id = ul.id || 'drawer-submenu-' + index;
                opener.setAttribute('aria-controls', ul.id);
                opener.setAttribute('aria-expanded', 'false');
            }

            item.querySelectorAll('li:not(.menu-item-has-children)').forEach(child => {
                child.addEventListener('click', e => e.stopPropagation());
            });
            item.addEventListener('click', function (event) {
                event.stopPropagation();
                // Its sub-level is already showing: the tap fell between two
                // links. Opening it again would count a level too many and slide
                // the menu out of the drawer.
                if (item.classList.contains('expanded')) {
                    return;
                }
                event.preventDefault();

                item.classList.add('expanded');
                setDrawerExpanded(item, true);

                drawer.querySelectorAll('.in-viewport').forEach((el) => el.classList.remove('in-viewport'));
                const panel = item.querySelector('ul');
                if (panel) {
                    panel.classList.add('in-viewport');
                }
                setFocusableToElementsInViewPort();

                expandedTargets.push(this);
                slideMenus();
                scrollMenuToTop();
            });
        });

        backer.addEventListener('click', function (event) {
            event.preventDefault();
            drawer.querySelectorAll('.in-viewport').forEach((el) => el.classList.remove('in-viewport'));

            if (expandedTargets.length > 0) {
                const parentList = expandedTargets[expandedTargets.length - 1].closest('ul');
                if (parentList) {
                    parentList.classList.add('in-viewport');
                }
                setFocusableToElementsInViewPort();

                const collapse = expandedTargets.pop();
                collapse.classList.remove('expanded');
                setDrawerExpanded(collapse, false);
                slideMenus();
                scrollMenuToTop();
                // Back where the reader was, not at the top of the list; after
                // the scroll, which focusing a link further down corrects.
                collapse.querySelector(':scope > a')?.focus();
            } else {
                closeMenuDrawer();
            }
        });

        // Anchors need an explicit Space activation (Enter is native for links,
        // Space is not). Enter is left alone so Ctrl/Shift/Cmd+Enter keep
        // opening a new tab or window. #menu-backer is deliberately NOT in this
        // selector: it is a <button>, which activates on both keys natively.
        header.addEventListener('keydown', function (e) {
            if (e.code === 'Space' && !e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey
                && e.target.matches('.navigation a')) {
                e.preventDefault();
                e.target.click();
            }
        });

        // One mode owner for mobile, desktop overflow and font/viewport changes.
        const navHeader = document.querySelector('.main-header');
        if (!navHeader) {
            return;
        }

        function refreshNavMode() {
            if (typeof window.__dreClassifyNav === 'function') {
                window.__dreClassifyNav();
            }
            // Widening past the threshold while the drawer is open: the inline
            // menu takes over, so retire the open drawer cleanly.
            if (navHeader.getAttribute('data-nav') === 'inline' && drawer.classList.contains('toggled')) {
                const hadFocus = drawer.contains(document.activeElement) || document.activeElement === toggle;
                closeMenuDrawer(false);
                if (hadFocus) navHeader.querySelector('.main-navigation a')?.focus();
            }
        }

        // A late init still wins over the header's load-time failure fallback.
        navHeader.classList.remove('nav-failed');
        navHeader.classList.add('nav-ready');
        refreshNavMode();

        // Debounced with a timeout, not requestAnimationFrame — rAF stalls in
        // hidden/background tabs and the mode must track window changes there too.
        window.addEventListener('resize', window.DREUtils.debounce(refreshNavMode, NAV_MODE_DEBOUNCE));

        // Webfonts change the menu's width — re-measure once they're in.
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(refreshNavMode);
        }
    }

    window.DREUtils.onReady(init);
})();
