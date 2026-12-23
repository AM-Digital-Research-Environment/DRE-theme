/** Native annotation disclosures: edge positioning, Escape focus return, and closing on a click outside. */
(function () {
    'use strict';
    function position(details) {
        const panel = details.querySelector('.annotation-tooltip');
        const content = details.querySelector('.annotation-tooltip__wrapper');
        if (!panel || !content || !details.open) return;
        panel.style.left = '0px';
        panel.style.bottom = '100%';
        const box = content.getBoundingClientRect();
        const margin = 16;
        if (box.right > window.innerWidth - margin) panel.style.left = (window.innerWidth - margin - box.right) + 'px';
        else if (box.left < margin) panel.style.left = (margin - box.left) + 'px';
        if (box.top < margin) panel.style.bottom = (-content.offsetHeight - margin) + 'px';
    }
    document.addEventListener('toggle', event => {
        if (event.target.matches?.('details.annotation-btn')) position(event.target);
    }, true);
    document.addEventListener('keydown', event => {
        const details = event.target.closest?.('details.annotation-btn[open]');
        if (event.key === 'Escape' && details) {
            event.preventDefault(); event.stopPropagation();
            details.open = false;
            details.querySelector('summary').focus();
        }
    });
    // A click outside closes them, and leaves focus where the click put it.
    document.addEventListener('click', event => {
        document.querySelectorAll('details.annotation-btn[open]').forEach(details => {
            if (!details.contains(event.target)) details.open = false;
        });
    });
    // One reposition per frame, however many resize events the frame brings.
    let frame = 0;
    window.addEventListener('resize', () => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
            frame = 0;
            document.querySelectorAll('details.annotation-btn[open]').forEach(position);
        });
    });
})();
