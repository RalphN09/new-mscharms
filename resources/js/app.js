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

/**
 * Header search bar. The search icons are links to /search, so they still work without JavaScript;
 * here they open the drop-down bar instead.
 *
 *   [data-search-toggle]  search icon links (aria-controls -> panel id)
 *   [data-search]         the panel, hidden by default
 *   [data-search-close]   close button inside the panel
 */
const searchPanel = document.querySelector('[data-search]');
const searchToggles = [...document.querySelectorAll('[data-search-toggle]')];

if (searchPanel && searchToggles.length > 0) {
    const searchInput = searchPanel.querySelector('input[type="search"]');
    let lastToggle = null;

    const setSearchOpen = (open) => {
        searchPanel.classList.toggle('hidden', !open);
        searchToggles.forEach((element) => element.setAttribute('aria-expanded', String(open)));

        if (open) {
            searchInput?.focus();
        } else {
            lastToggle?.focus();
        }
    };

    searchToggles.forEach((element) => {
        element.setAttribute('role', 'button');
        element.setAttribute('aria-expanded', 'false');

        element.addEventListener('click', (event) => {
            event.preventDefault();
            lastToggle = element;
            setSearchOpen(searchPanel.classList.contains('hidden'));
        });
    });

    searchPanel.querySelector('[data-search-close]')?.addEventListener('click', () => setSearchOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !searchPanel.classList.contains('hidden')) {
            setSearchOpen(false);
        }
    });

    document.addEventListener('click', (event) => {
        const clickedToggle = searchToggles.some((element) => element.contains(event.target));

        if (!searchPanel.classList.contains('hidden') && !searchPanel.contains(event.target) && !clickedToggle) {
            searchPanel.classList.add('hidden');
            searchToggles.forEach((element) => element.setAttribute('aria-expanded', 'false'));
        }
    });
}

/**
 * Search page filters.
 *
 * From the lg breakpoint the filter sidebar is always visible and each change re-runs the search,
 * so the "Apply filters" button is hidden there. Below lg the filters sit behind a toggle and are
 * applied with the button, so shoppers can pick several before the page reloads.
 *
 *   [data-filter-form]         the search form
 *   [data-filters]             the filter fields
 *   [data-filters-bar]         mobile bar holding the toggle, hidden until JavaScript runs
 *   [data-filters-toggle]      button that shows or hides the filters below lg
 *   [data-filter-actions]      wrapper of the Apply / Clear all controls
 *   [data-submit-on-change]    fields that re-run the search at every size (sort)
 *   [data-default-value]       a field's default; left out of the URL when it is unchanged
 */
document.querySelectorAll('[data-filter-form]').forEach((form) => {
    const filters = form.querySelector('[data-filters]');
    const bar = form.querySelector('[data-filters-bar]');
    const filtersToggle = form.querySelector('[data-filters-toggle]');
    const desktop = window.matchMedia('(min-width: 64rem)');

    if (filters && bar && filtersToggle) {
        bar.classList.replace('hidden', 'flex');
        filters.classList.add('max-lg:hidden');
        form.querySelector('[data-filter-actions] [type="submit"]')?.classList.add('lg:hidden');

        filtersToggle.addEventListener('click', () => {
            const open = filters.classList.toggle('max-lg:hidden') === false;
            filtersToggle.setAttribute('aria-expanded', String(open));
        });
    }

    // Keep shareable URLs short: drop "Any price" (empty) and the default sort order.
    form.addEventListener('formdata', (event) => {
        [...event.formData.entries()]
            .filter(([name, value]) => value === '' || form.elements[name]?.dataset?.defaultValue === value)
            .forEach(([name]) => event.formData.delete(name));
    });

    form.addEventListener('change', (event) => {
        const submitsEverywhere = event.target.closest('[data-submit-on-change]');
        const isFilter = filters?.contains(event.target);

        if (submitsEverywhere || (isFilter && desktop.matches)) {
            form.requestSubmit();
        }
    });
});

/**
 * Favourite (heart) buttons. Each is a real form that works without JavaScript; here it is sent
 * with fetch so the page does not reload. The add and remove routes share a URL, so only the
 * hidden _method field flips. Every heart for the same product updates, as does the header count.
 *
 *   [data-favourite-form]    the form (action = the product's favourites URL)
 *   [data-favourite-method]  hidden _method input: POST to add, DELETE to remove
 *   [data-favourites-count]  header badge, hidden while the count is zero
 *   [data-favourites-link]   header link whose aria-label carries the count
 */
document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-favourite-form]');

    if (!form) {
        return;
    }

    event.preventDefault();

    const button = form.querySelector('[aria-pressed]');

    if (button.disabled) {
        return;
    }

    button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!response.ok) {
            throw new Error(`Favourite request failed with ${response.status}`);
        }

        const { favourite, count } = await response.json();

        document.querySelectorAll('[data-favourite-form]').forEach((other) => {
            if (other.action !== form.action) {
                return;
            }

            other.querySelector('[data-favourite-method]').value = favourite ? 'DELETE' : 'POST';
            const otherButton = other.querySelector('[aria-pressed]');
            otherButton.setAttribute('aria-pressed', String(favourite));
            otherButton.title = favourite ? 'Remove from favourites' : 'Save to favourites';
        });

        document.querySelectorAll('[data-favourites-count]').forEach((badge) => {
            badge.textContent = count;
            badge.classList.toggle('hidden', count === 0);
        });

        document.querySelectorAll('[data-favourites-link]').forEach((link) => {
            link.setAttribute('aria-label', `Favourites, ${count} ${count === 1 ? 'piece' : 'pieces'}`);
        });
    } catch {
        // Fall back to a normal form post (for example after the session's CSRF token expired).
        form.submit();
    } finally {
        button.disabled = false;
    }
});

/**
 * The admin's pop-up message (<x-storefront.site-message>). How often it opens:
 *   once     once per visitor (per version: an edited message shows again)
 *   session  once per browser session
 *   always   on every page load
 * While it opens, the promotion pop-up below waits for another page.
 *
 *   dialog[data-site-message][data-frequency][data-version]
 */
const siteMessage = document.querySelector('dialog[data-site-message]');
let siteMessageOpens = false;

if (siteMessage) {
    const { frequency, version } = siteMessage.dataset;
    const storageKey = `site-message-seen-${version}`;
    let storage = null;
    let seen = false;

    try {
        storage = { once: window.localStorage, session: window.sessionStorage }[frequency] ?? null;
        seen = storage?.getItem(storageKey) === '1';
    } catch {
        // Storage can be unavailable (private mode); then the message simply shows.
    }

    if (!seen) {
        siteMessageOpens = true;

        window.setTimeout(() => {
            siteMessage.showModal();

            try {
                storage?.setItem(storageKey, '1');
            } catch {
                // Ignore: the message will show again next time.
            }
        }, 800);
    }

    // Clicking the backdrop (outside the panel) closes it.
    siteMessage.addEventListener('click', (event) => {
        if (event.target === siteMessage) {
            siteMessage.close();
        }
    });
}

/**
 * Promotion pop-up (<x-storefront.promo-popup>). Opens shortly after load unless the shopper
 * dismissed this promotion before; the welcome-code pop-up ([data-promo-always]) always opens,
 * since the server only renders it once.
 *
 *   dialog[data-promo-popup][data-promo-id]  the dialog
 *   [data-promo-code]                        the code text
 *   [data-promo-copy]                        copies the code to the clipboard
 */
const promoPopup = document.querySelector('dialog[data-promo-popup]');

if (promoPopup) {
    const storageKey = `promo-popup-dismissed-${promoPopup.dataset.promoId}`;
    const alwaysShow = promoPopup.hasAttribute('data-promo-always');
    let dismissed = false;

    try {
        dismissed = window.localStorage.getItem(storageKey) === '1';
    } catch {
        // Storage can be unavailable (private mode); then the pop-up simply shows.
    }

    if (alwaysShow || (!dismissed && !siteMessageOpens)) {
        window.setTimeout(() => promoPopup.showModal(), 800);
    }

    promoPopup.addEventListener('close', () => {
        try {
            window.localStorage.setItem(storageKey, '1');
        } catch {
            // Ignore: the pop-up will show again next visit.
        }
    });

    // Clicking the backdrop (outside the panel) closes it.
    promoPopup.addEventListener('click', (event) => {
        if (event.target === promoPopup) {
            promoPopup.close();
        }
    });

    const copyButton = promoPopup.querySelector('[data-promo-copy]');

    copyButton?.addEventListener('click', async () => {
        const code = promoPopup.querySelector('[data-promo-code]')?.textContent.trim();

        try {
            await navigator.clipboard.writeText(code);
            copyButton.textContent = 'Copied';
        } catch {
            copyButton.textContent = 'Select and copy';
        }
    });
}

/**
 * Admin: ask before destructive form submissions.
 *
 *   form[data-confirm]  the question; cancelling stops the submit
 */
document.addEventListener('submit', (event) => {
    const question = event.target.closest('form[data-confirm]')?.dataset.confirm;

    if (question && !window.confirm(question)) {
        event.preventDefault();
    }
});

/**
 * Admin: add/remove repeated rows (product details and sizes). Without JavaScript the
 * existing rows still submit; adding needs JavaScript.
 *
 *   [data-rows]          the group
 *   [data-rows-list]     the list rows live in
 *   [data-row]           one row
 *   [data-row-remove]    button removing its row
 *   [data-row-add]       button appending a copy of the template
 *   template[data-row-template]  the new-row markup; __INDEX__ is replaced with a unique index
 */
document.querySelectorAll('[data-rows]').forEach((group) => {
    const list = group.querySelector('[data-rows-list]');
    const template = group.querySelector('template[data-row-template]');
    let nextIndex = list.querySelectorAll('[data-row]').length;

    group.addEventListener('click', (event) => {
        if (event.target.closest('[data-row-remove]')) {
            event.target.closest('[data-row]')?.remove();
        }

        if (event.target.closest('[data-row-add]')) {
            list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', `n${nextIndex++}`));
            list.lastElementChild?.querySelector('input')?.focus();
        }
    });
});

/**
 * Admin: product photos. Current photos can be reordered and removed (their hidden
 * photos[] inputs follow the DOM order); chosen files show as previews before saving and
 * can be taken out again.
 *
 *   [data-photo-manager]  the section
 *   [data-photo-list]     current photos; [data-photo] items with [data-photo-move="up|down"],
 *                         [data-photo-remove] and a [data-photo-main] label on the first
 *   [data-photo-input]    the multiple file input
 *   [data-photo-previews] where previews of chosen files are shown
 */
document.querySelectorAll('[data-photo-manager]').forEach((manager) => {
    const list = manager.querySelector('[data-photo-list]');
    const input = manager.querySelector('[data-photo-input]');
    const previews = manager.querySelector('[data-photo-previews]');
    let chosen = [];

    const markMain = () => {
        list.querySelectorAll('[data-photo]').forEach((item, index) => {
            item.querySelector('[data-photo-main]').hidden = index !== 0;
        });
    };

    list.addEventListener('click', (event) => {
        const item = event.target.closest('[data-photo]');
        const move = event.target.closest('[data-photo-move]')?.dataset.photoMove;

        if (!item) {
            return;
        }

        if (event.target.closest('[data-photo-remove]')) {
            item.remove();
        } else if (move === 'up' && item.previousElementSibling) {
            item.previousElementSibling.before(item);
        } else if (move === 'down' && item.nextElementSibling) {
            item.nextElementSibling.after(item);
        }

        markMain();
    });

    const syncInput = () => {
        const transfer = new DataTransfer();
        chosen.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
    };

    const renderPreviews = () => {
        previews.querySelectorAll('img').forEach((image) => URL.revokeObjectURL(image.src));
        previews.replaceChildren(...chosen.map((file, index) => {
            const item = document.createElement('li');
            item.className = 'flex flex-col gap-2';
            item.innerHTML = `
                <div class="relative aspect-product overflow-hidden bg-surface">
                    <img alt="" class="size-full object-cover">
                    <span class="badge absolute top-2 left-2">New</span>
                </div>
                <div class="flex items-center justify-between gap-2 text-xs text-muted">
                    <span class="truncate"></span>
                    <button type="button" class="btn btn-outline btn-sm px-2 text-sale" aria-label="Remove this new photo">Remove</button>
                </div>`;
            item.querySelector('img').src = URL.createObjectURL(file);
            item.querySelector('.truncate').textContent = file.name;
            item.querySelector('button').addEventListener('click', () => {
                chosen.splice(index, 1);
                syncInput();
                renderPreviews();
            });

            return item;
        }));
    };

    input.addEventListener('change', () => {
        chosen = [...chosen, ...input.files];
        syncInput();
        renderPreviews();
    });
});

/**
 * Admin: single photo with a live preview (category form).
 *
 *   [data-single-photo]          wrapper
 *   [data-single-photo-input]    the file input
 *   [data-single-photo-preview]  box whose contents are replaced by the chosen picture
 */
document.querySelectorAll('[data-single-photo]').forEach((wrapper) => {
    const input = wrapper.querySelector('[data-single-photo-input]');
    const preview = wrapper.querySelector('[data-single-photo-preview]');

    input.addEventListener('change', () => {
        const file = input.files[0];

        if (!file) {
            return;
        }

        const image = document.createElement('img');
        image.src = URL.createObjectURL(file);
        image.alt = 'New photo (not saved yet)';
        image.className = 'size-full object-cover';
        preview.replaceChildren(image);
    });
});

/**
 * Admin: move cards up and down (home page sections). Each [data-reorder-item] carries its
 * own hidden order[] input, so the submitted order follows the cards on screen.
 *
 *   [data-reorder]                       the list
 *   [data-reorder-item]                  a card that can move (others stay put)
 *   [data-move="up"] / [data-move="down"] the buttons inside a card
 */
document.querySelectorAll('[data-reorder]').forEach((list) => {
    const items = () => [...list.children].filter((item) => item.hasAttribute('data-reorder-item'));

    const refresh = () => {
        const movable = items();

        movable.forEach((item, index) => {
            item.querySelector('[data-move="up"]').disabled = index === 0;
            item.querySelector('[data-move="down"]').disabled = index === movable.length - 1;
        });
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-move]');
        const item = button?.closest('[data-reorder-item]');

        if (!item) {
            return;
        }

        const movable = items();
        const index = movable.indexOf(item);

        if (button.dataset.move === 'up' && index > 0) {
            movable[index - 1].before(item);
        } else if (button.dataset.move === 'down' && index < movable.length - 1) {
            movable[index + 1].after(item);
        }

        refresh();
        item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        (button.disabled ? item.querySelector('[data-move]:not(:disabled)') : button)?.focus();
    });

    refresh();
});

/**
 * Admin: mirror a field's text into a preview while typing (pop-up & banner page).
 *
 *   [data-preview-of="popup[title]"]   shows that field's value; hidden while it is empty
 *   [data-preview-empty="Your title"]  shown instead of hiding
 */
document.querySelectorAll('[data-preview-of]').forEach((target) => {
    const field = target.closest('form')?.elements.namedItem(target.dataset.previewOf);

    if (!field) {
        return;
    }

    const update = () => {
        const text = field.value.trim();
        target.textContent = text || target.dataset.previewEmpty || '';
        target.hidden = text === '' && !target.dataset.previewEmpty;
    };

    field.addEventListener('input', update);
    update();
});

/**
 * Admin: show a part of a form only while another field has certain values (promotion form).
 * Hidden parts still submit; the server ignores fields that don't apply.
 *
 *   [data-show-when="trigger=code,welcome"]          shown while the field named "trigger" is code or welcome
 *   [data-show-when="display=popup|trigger=welcome"] "|" means either condition is enough
 */
const conditionalParts = [...document.querySelectorAll('[data-show-when]')];

if (conditionalParts.length > 0) {
    const isShown = (part) =>
        part.dataset.showWhen.split('|').some((condition) => {
            const [name, values] = condition.split('=');
            const field = part.closest('form')?.elements.namedItem(name);

            return values.split(',').includes(field?.value ?? '');
        });

    const update = () => conditionalParts.forEach((part) => {
        part.hidden = !isShown(part);
    });

    document.addEventListener('change', update);
    update();
}

/**
 * Admin: searchable tick lists (promotion products and categories). Filtering only hides
 * rows, so ticks are never lost and hidden ticked rows still submit. The tools stay hidden
 * without JavaScript, leaving a plain list.
 *
 *   [data-pick="product|products"]  the picker; the singular|plural noun for the count
 *   [data-pick-tools]               search and filters, revealed here
 *   [data-pick-search]              text box; every word must match the row's data-search
 *   [data-pick-category]            optional select; matched against the row's data-category
 *   [data-pick-selected-only]       optional checkbox: show only ticked rows
 *   [data-pick-item]                one row, holding its checkbox
 *   [data-pick-count]               "3 products selected · showing 12 of 40"
 *   [data-pick-empty]               shown when nothing matches
 */
document.querySelectorAll('[data-pick]').forEach((picker) => {
    const [singular, plural] = picker.dataset.pick.split('|');
    const search = picker.querySelector('[data-pick-search]');
    const category = picker.querySelector('[data-pick-category]');
    const selectedOnly = picker.querySelector('[data-pick-selected-only]');
    const items = [...picker.querySelectorAll('[data-pick-item]')];
    const count = picker.querySelector('[data-pick-count]');
    const empty = picker.querySelector('[data-pick-empty]');

    picker.querySelector('[data-pick-tools]').hidden = false;

    const update = () => {
        const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        let shown = 0;
        let selected = 0;

        items.forEach((item) => {
            const ticked = item.querySelector('input[type="checkbox"]').checked;
            const visible = words.every((word) => item.dataset.search.includes(word))
                && (!category?.value || item.dataset.category === category.value)
                && (!selectedOnly?.checked || ticked);

            item.hidden = !visible;
            shown += visible ? 1 : 0;
            selected += ticked ? 1 : 0;
        });

        count.textContent = `${selected} ${selected === 1 ? singular : plural} selected · showing ${shown} of ${items.length}`;
        empty.hidden = shown > 0;
    };

    // Enter in the search box would otherwise submit the whole promotion form.
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });

    picker.addEventListener('input', update);
    picker.addEventListener('change', update);
    update();
});

/**
 * Admin: enlarged photo viewer (<x-admin.photo-lightbox>). A [data-lightbox-open] button
 * wrapping an <img> opens it with that image's sources (the thumbnail's src is already its
 * largest size). Being a modal, closing it leaves the page and its filters untouched.
 */
const lightbox = document.querySelector('dialog[data-lightbox]');

if (lightbox) {
    const image = lightbox.querySelector('[data-lightbox-image]');
    const caption = lightbox.querySelector('[data-lightbox-caption]');

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-lightbox-open]');
        const thumbnail = trigger?.querySelector('img');

        if (!thumbnail) {
            return;
        }

        if (thumbnail.srcset) {
            image.srcset = thumbnail.srcset;
            image.sizes = '(min-width: 44rem) 42rem, 100vw';
        }

        image.src = thumbnail.getAttribute('src');
        image.alt = trigger.dataset.lightboxCaption ?? '';
        caption.textContent = trigger.dataset.lightboxCaption ?? '';
        lightbox.showModal();
    });

    // A click on the dimmed backdrop lands on the <dialog> itself.
    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox) {
            lightbox.close();
        }
    });

    lightbox.addEventListener('close', () => {
        image.removeAttribute('srcset');
        image.removeAttribute('sizes');
        image.removeAttribute('src');
    });
}

/**
 * Checkout: the city list shows only the chosen governorate's districts (plus "Other"),
 * and the delivery fee, estimate and total follow the governorate. The server works the
 * fee out again when the order is placed.
 *
 *   select[data-governorate]  the governorate
 *   select[data-city]         cities in <optgroup data-governorate="…">, then the "Other" option
 *   [data-checkout-summary]   data-amount (cents after discount) and data-zones (JSON:
 *                             governorate => {fee, estimate}), holding [data-delivery-fee],
 *                             [data-delivery-estimate] and [data-order-total]
 */
const governorateSelect = document.querySelector('select[data-governorate]');
const citySelect = document.querySelector('select[data-city]');
const checkoutSummary = document.querySelector('[data-checkout-summary]');

if (governorateSelect && citySelect) {
    const placeholder = citySelect.querySelector('option[value=""]');
    const groups = [...citySelect.querySelectorAll('optgroup')];
    const other = [...citySelect.options].find((option) => option.parentElement === citySelect && option.value !== '');

    const showCities = () => {
        const chosen = citySelect.value;
        const governorate = governorateSelect.value;
        const matching = groups.filter((group) => group.dataset.governorate === governorate);

        citySelect.replaceChildren(placeholder, ...matching, ...(governorate ? [other] : []));
        citySelect.disabled = !governorate;
        citySelect.value = [...citySelect.options].some((option) => option.value === chosen) ? chosen : '';
        citySelect.dispatchEvent(new Event('change', { bubbles: true }));
    };

    governorateSelect.addEventListener('change', showCities);
    showCities();
}

if (governorateSelect && checkoutSummary) {
    const zones = JSON.parse(checkoutSummary.dataset.zones);
    const amount = Number(checkoutSummary.dataset.amount);
    const fee = checkoutSummary.querySelector('[data-delivery-fee]');
    const estimate = checkoutSummary.querySelector('[data-delivery-estimate]');
    const total = checkoutSummary.querySelector('[data-order-total]');

    // Same output as App\Support\Money::format(): "$1,390", or "$12.50" when there are cents.
    const money = (cents) => new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: cents % 100 === 0 ? 0 : 2,
        maximumFractionDigits: cents % 100 === 0 ? 0 : 2,
    }).format(cents / 100);

    const showFee = () => {
        const zone = zones[governorateSelect.value];

        if (!zone) {
            fee.innerHTML = '<span class="text-muted">Choose your governorate</span>';
            estimate.textContent = '';
            total.textContent = money(amount);

            return;
        }

        fee.textContent = zone.fee === 0 ? 'Free' : money(zone.fee);
        estimate.textContent = zone.estimate ?? '';
        total.textContent = money(amount + zone.fee);
    };

    governorateSelect.addEventListener('change', showFee);
    showFee();
}
