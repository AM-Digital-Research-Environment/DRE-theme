/**
 * Language switcher (view/common/language-switcher.phtml).
 *
 * Opens and closes the header's list of languages, and keeps the reader's
 * place: DRE Search and the visualisations write the search, filters and tab
 * into the address without a reload, so the links the server printed are out
 * of date by the time one is followed. Each link takes the current query and
 * fragment at that moment. Without this script the list shows in the header
 * (`html:not(.js)`) and the links work as printed.
 */
(function () {
    'use strict';

    const TOGGLE = '[data-language-toggle]';

    function setOpen(toggle, open) {
        toggle.setAttribute('aria-expanded', String(open));
    }

    function init() {
        document.querySelectorAll('[data-language-switcher]').forEach((switcher) => {
            const toggle = switcher.querySelector(TOGGLE);
            if (!toggle) return;
            const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';

            toggle.addEventListener('click', () => setOpen(toggle, !isOpen()));
            document.addEventListener('click', (event) => {
                if (!switcher.contains(event.target)) setOpen(toggle, false);
            });
            // On the document: Safari does not focus a button that is clicked,
            // so the key would not pass through the switcher.
            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape' || !isOpen()) return;
                setOpen(toggle, false);
                toggle.focus();
            });
            // Focus moving on closes it, as a click outside does. A click on
            // nothing focusable has no relatedTarget and is handled above.
            switcher.addEventListener('focusout', (event) => {
                if (event.relatedTarget && !switcher.contains(event.relatedTarget)) setOpen(toggle, false);
            });
        });

        // `auxclick` and `contextmenu` too: a middle click or "Open in a new
        // tab" must lead to the same place as a plain click.
        for (const type of ['click', 'auxclick', 'contextmenu']) {
            document.addEventListener(type, (event) => {
                const link = event.target.closest?.('[data-language-keep]');
                if (!link) return;
                link.search = window.location.search;
                link.hash = window.location.hash;
            }, true);
        }
    }

    window.DREUtils.onReady(init);
})();
