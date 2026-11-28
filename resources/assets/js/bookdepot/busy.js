/**
 * BookDepot: a spinner on every button and link that's waiting.
 *
 * Pressing anything that waits on the server or opens another page shows
 * Herozi's button spinner (the ring from the template's Spinners page) on it
 * until the answer comes, and locks it so it can't be pressed twice:
 *
 *  - Buttons with a label: soft colour, the ring and "Please wait…".
 *  - Icon-only buttons and page numbers: the icon becomes the ring; the
 *    button keeps its size.
 *  - Links (sidebar, menus, tabs, text links): the link's icon spins, or a
 *    small ring appears after its text.
 *
 * Nothing needs adding to the pages. It follows:
 *  - Livewire actions (wire:click, wire:submit…): from the press until the
 *    answer has arrived, or the page it redirects to has opened (Livewire
 *    keeps data-loading on the element until then).
 *  - Calls made from a script ($wire.save() in Alpine, the till, confirmations
 *    from BookDepot.confirm): put on the button pressed just before.
 *  - wire:navigate links, ordinary links and ordinary forms: until the next
 *    page has opened.
 *  - x-busy="expression" on any element: busy while the expression is true.
 *
 * Instant actions (opening a menu or a pop-up, switching a tab in the page)
 * don't wait for anything, so they get no spinner. Add data-no-busy to an
 * element (or a container) where a spinner isn't wanted, e.g. because that
 * area shows its own.
 *
 * Styles: "Busy buttons and links" in resources/assets/scss/custom.scss.
 */
(function () {
    'use strict';

    const BookDepot = (window.BookDepot = window.BookDepot || {});

    /** What can show a spinner. Inputs can't hold one; rows and cards look wrong with one. */
    const PRESSABLE = 'a, button, [role="button"], .btn, .dropdown-item, .nav-link, .page-link, .list-group-item-action';
    /** Shown as a ring that keeps the button's size. */
    const ICON_ONLY = '.icon-btn, .icon-btn-sm, .icon-btn-lg, .page-link, .btn-close';

    const LIVEWIRE = 'livewire';
    const NAVIGATION = 'navigation';
    /** A slow page still shows the browser's own loading; this only frees a link that went nowhere. */
    const NAVIGATION_GIVE_UP_MS = 20000;
    /** How long after a press a call from a script still counts as that press. */
    const PRESS_WINDOW_MS = 400;

    /** element → Set of reasons it's busy (several requests can overlap). */
    const reasons = new WeakMap();
    /** Elements kept busy until the next page has opened. */
    const navigating = new Set();
    /** min-width each busy element had before, to put back. */
    const savedMinWidth = new WeakMap();

    function pressable(el) {
        return el instanceof Element
            && !el.matches('input, select, textarea')
            && el.matches(PRESSABLE)
            && !el.closest('[data-no-busy]');
    }

    function hold(el, reason) {
        if (!pressable(el)) {
            return;
        }
        if (!reasons.has(el)) {
            reasons.set(el, new Set());
        }
        reasons.get(el).add(reason);
        render(el);
    }

    function release(el, reason) {
        reasons.get(el)?.delete(reason);
        render(el);
    }

    /** Show or clear the spinner to match. Safe to call any number of times. */
    function render(el) {
        const busy = (reasons.get(el)?.size ?? 0) > 0;
        const shown = el.hasAttribute('data-busy') && el.querySelector(':scope .bd-busy-part');
        if (busy && !shown) {
            clear(el); // a Livewire update may have left half of it
            show(el);
        } else if (!busy && (el.hasAttribute('data-busy') || el.querySelector(':scope .bd-busy-part'))) {
            clear(el);
        }
    }

    /** Text a sighted user sees (labels hidden at this screen size don't count). */
    function hasVisibleText(el) {
        // A button that isn't on screen right now (e.g. in a closed panel) is judged by its markup.
        const rendered = el.getClientRects().length > 0;
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            const node = walker.currentNode;
            const parent = node.parentElement;
            if (node.textContent.trim() === '' || parent.closest('.visually-hidden, .visually-hidden-focusable, .bd-busy-part')) {
                continue;
            }
            if (!rendered || parent.getClientRects().length > 0) {
                return true;
            }
        }
        return false;
    }

    function modeOf(el) {
        if (el.matches(ICON_ONLY)) {
            return 'icon';
        }
        if (el.matches('.btn')) {
            return hasVisibleText(el) ? 'text' : 'icon';
        }
        return 'link';
    }

    function part(tag, className, attributes = {}) {
        const node = document.createElement(tag);
        node.className = className + ' bd-busy-part';
        Object.entries(attributes).forEach(([name, value]) => node.setAttribute(name, value));
        return node;
    }

    /** Herozi's button spinner markup: a ring plus a status label (visible or for screen readers). */
    function show(el) {
        const mode = modeOf(el);
        const style = getComputedStyle(el);
        const ring = part('span', 'spinner-border spinner-border-sm', { 'aria-hidden': 'true' });
        const label = part('span', mode === 'text' ? 'ms-1' : 'visually-hidden', { role: 'status' });
        label.textContent = mode === 'text' ? 'Please wait…' : 'Loading…';

        if (mode === 'text' || mode === 'icon') {
            // Never narrower than before, so the buttons around it don't shift.
            savedMinWidth.set(el, el.style.minWidth);
            el.style.minWidth = `${el.getBoundingClientRect().width}px`;
        }

        if (mode === 'text') {
            // The button's own content shrinks to nothing (see custom.scss), so these carry its size.
            ring.style.fontSize = label.style.fontSize = style.fontSize;
            label.style.lineHeight = style.lineHeight;
            el.append(ring, label);
        } else if (mode === 'icon') {
            ring.style.color = style.color; // the button's own content turns transparent
            el.append(ring, label);
        } else {
            ring.classList.add('bd-busy-inline');
            const icon = el.querySelector('i[class*="ri-"], svg');
            if (icon) {
                const iconStyle = getComputedStyle(icon);
                ring.style.fontSize = iconStyle.fontSize;
                ring.style.marginLeft = iconStyle.marginLeft; // keeps the icon's spacing (me-1, me-2…)
                ring.style.marginRight = iconStyle.marginRight;
                icon.after(ring); // custom.scss hides the icon in front of it
            } else {
                ring.classList.add('ms-1');
                el.append(ring);
            }
            el.append(label);
        }

        el.setAttribute('data-busy', mode);
        el.setAttribute('aria-busy', 'true');
    }

    function clear(el) {
        el.querySelectorAll(':scope .bd-busy-part').forEach((node) => node.remove());
        if (savedMinWidth.has(el)) {
            el.style.minWidth = savedMinWidth.get(el);
            savedMinWidth.delete(el);
        }
        el.removeAttribute('data-busy');
        el.removeAttribute('aria-busy');
    }

    /* ------------------------------------------------------------------ *
     * Livewire actions started from an element (wire:click, wire:submit…)
     * ------------------------------------------------------------------ */

    new MutationObserver((records) => {
        records.forEach(({ target, attributeName }) => {
            if (attributeName === 'data-loading') {
                target.hasAttribute('data-loading') ? hold(target, LIVEWIRE) : release(target, LIVEWIRE);
            } else if (reasons.has(target)) {
                render(target); // a Livewire update replaced the button while it's still waiting
            }
        });
    }).observe(document.documentElement, { subtree: true, attributes: true, attributeFilter: ['data-loading', 'data-busy'] });

    /* ------------------------------------------------------------------ *
     * Calls made from a script: credited to the button pressed just before
     * ------------------------------------------------------------------ */

    let lastPress = null;

    function press(el) {
        lastPress = el ? { el, at: performance.now() } : null;
    }

    function recentPress() {
        if (!lastPress || performance.now() - lastPress.at > PRESS_WINDOW_MS || !lastPress.el.isConnected) {
            return null;
        }
        return lastPress.el;
    }

    let pageSwitching = false;

    document.addEventListener('livewire:init', () => {
        window.Livewire.interceptAction(({ action, onFinish }) => {
            // Livewire marks the element an action came from (data-loading) only once
            // its request is sent, which waits while an earlier request on the page
            // is still out; this shows the spinner at the press. A wire:submit
            // action names the submit button as targetEl (a poll names none).
            const origin = action.origin;
            const el = origin
                ? (Object.prototype.hasOwnProperty.call(origin, 'targetEl') ? origin.targetEl : origin.el)
                : recentPress();
            if (!el) {
                return;
            }
            const reason = Symbol('action');
            hold(el, reason);
            onFinish(() => {
                // An action that opens another page keeps its spinner until that page is there.
                if (pageSwitching) {
                    navigating.add(el);
                    hold(el, NAVIGATION);
                }
                release(el, reason);
            });
        });
    });

    /** A confirmation's "yes" counts as pressing the button that asked for it again. */
    const confirm = BookDepot.confirm;
    if (typeof confirm === 'function') {
        BookDepot.confirm = function (...args) {
            const opener = recentPress();
            return confirm.apply(this, args).then((ok) => {
                if (ok && opener) {
                    press(opener);
                }
                return ok;
            });
        };
    }

    /* ------------------------------------------------------------------ *
     * Links and ordinary forms: busy until the next page has opened
     * ------------------------------------------------------------------ */

    function navigate(el, leavesThePage) {
        if (!pressable(el)) {
            return;
        }
        navigating.add(el);
        hold(el, NAVIGATION);
        if (leavesThePage) {
            setTimeout(() => releaseNavigation(el), NAVIGATION_GIVE_UP_MS); // e.g. it was a download
        }
    }

    function releaseNavigation(el) {
        navigating.delete(el);
        release(el, NAVIGATION);
    }

    function releaseAllNavigation() {
        Array.from(navigating).forEach(releaseNavigation);
        // Livewire keeps a copy of each page for the Back button, taken after the click.
        document.querySelectorAll('[data-busy]').forEach((el) => {
            if (!reasons.get(el)?.size) {
                clear(el);
            }
        });
    }

    function onLinkClick(event) {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return; // opens in a new tab or window
        }
        const link = event.target.closest?.('a[href]');
        if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-bs-toggle')) {
            return;
        }
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || /^(javascript|mailto|tel|sms):/i.test(href)) {
            return;
        }
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) {
            return; // another site: the browser shows its own loading
        }
        if (url.hash && url.pathname === window.location.pathname && url.search === window.location.search) {
            return; // a jump within this page
        }
        const livewire = Array.from(link.attributes).some((attribute) => attribute.name.startsWith('wire:navigate'));
        if (!livewire && event.defaultPrevented) {
            return; // a script took the click
        }
        navigate(link, !livewire);
    }

    function onFormSubmit(event) {
        if (event.defaultPrevented) {
            return; // wire:submit and scripts handle their own
        }
        const form = event.target;
        if (form.target && form.target !== '_self') {
            return;
        }
        navigate(event.submitter || form.querySelector('[type="submit"], button:not([type])'), true);
    }

    /* ------------------------------------------------------------------ *
     * x-busy="expression"
     * ------------------------------------------------------------------ */

    document.addEventListener('alpine:init', () => {
        window.Alpine.directive('busy', (el, { expression }, { effect, evaluateLater, cleanup }) => {
            const reason = Symbol('x-busy');
            const busy = evaluateLater(expression);
            effect(() => busy((value) => (value ? hold(el, reason) : release(el, reason))));
            cleanup(() => release(el, reason));
        });
    });

    /* ------------------------------------------------------------------ *
     * Wiring
     * ------------------------------------------------------------------ */

    // Capture phase, so these run before the page's own click handlers.
    document.addEventListener('click', (event) => {
        const busy = event.target.closest?.('[data-busy]');
        if (busy) {
            event.preventDefault();
            event.stopImmediatePropagation(); // already working: a second press does nothing
            return;
        }
        const el = event.target.closest?.(PRESSABLE);
        press(el && pressable(el) ? el : null);
    }, true);

    document.addEventListener('click', onLinkClick);
    document.addEventListener('submit', onFormSubmit);

    document.addEventListener('livewire:navigate', (event) => {
        pageSwitching = true;
        queueMicrotask(() => {
            if (event.defaultPrevented) {
                pageSwitching = false; // something stopped it
            }
        });
    });
    document.addEventListener('livewire:navigated', () => {
        pageSwitching = false;
        releaseAllNavigation();
    });
    // Coming Back to a page the browser kept in memory.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            releaseAllNavigation();
        }
    });

    BookDepot.busy = { hold, release };
})();
