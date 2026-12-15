/**
 * Mobile navigation drawer.
 *
 * Markup contract (see components/storefront/header.blade.php):
 *   [data-menu-toggle]  button that opens the drawer (aria-controls -> drawer id)
 *   [data-menu]         the drawer, hidden by default
 *   [data-menu-close]   any element inside the drawer that closes it
 */
const toggle = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('[data-menu]');

if (toggle && menu) {
    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', String(open));
        document.documentElement.classList.toggle('overflow-hidden', open);

        if (open) {
            menu.querySelector('a, button')?.focus();
        } else {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(true));

    menu.querySelectorAll('[data-menu-close]').forEach((element) => {
        element.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !menu.classList.contains('hidden')) {
            setOpen(false);
        }
    });

    // Close if the viewport grows past the mobile breakpoint while open.
    window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
        if (event.matches && !menu.classList.contains('hidden')) {
            setOpen(false);
        }
    });
}

/**
 * Product gallery pager (mobile swipe row).
 *
 *   [data-gallery]        wrapper
 *   [data-gallery-track]  horizontally scrolling list of slides
 *   [data-gallery-dot]    one indicator per slide; the current one gets [data-active]
 */
document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const track = gallery.querySelector('[data-gallery-track]');
    const dots = [...gallery.querySelectorAll('[data-gallery-dot]')];

    if (!track || dots.length === 0) {
        return;
    }

    let frame = null;

    track.addEventListener(
        'scroll',
        () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const index = Math.round(track.scrollLeft / track.clientWidth);
                dots.forEach((dot, dotIndex) => dot.toggleAttribute('data-active', dotIndex === index));
            });
        },
        { passive: true },
    );
});

/**
 * Forms that submit as soon as a field changes (bag quantity selects).
 * The visible submit button is only a no-JavaScript fallback, so it is hidden here.
 *
 *   [data-auto-submit]         the form
 *   [data-auto-submit-button]  fallback submit button inside it
 */
document.querySelectorAll('[data-auto-submit]').forEach((form) => {
    form.querySelector('[data-auto-submit-button]')?.classList.add('hidden');

    form.addEventListener('change', () => form.requestSubmit());
});
