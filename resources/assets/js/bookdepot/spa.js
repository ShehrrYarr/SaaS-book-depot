/**
 * BookDepot SPA layer for the Herozi template.
 *
 * Herozi's own scripts (app.js, sidebar.js) set everything up once, on
 * DOMContentLoaded. Livewire's wire:navigate switches pages without a browser
 * reload, so DOMContentLoaded never fires again and those scripts either stop
 * working or bind twice. This file takes over that job:
 *
 *  - Persistent chrome (sidebar, header) is wired up once, through event
 *    delegation, so nothing is ever bound twice.
 *  - On first load and after every navigation, the sidebar's active item is
 *    re-synced and page-level widgets (tooltips, popovers, SimpleBar) start.
 *  - Before every navigation, overlays are closed and Bootstrap instances
 *    belonging to the outgoing page are disposed, so nothing leaks.
 *
 * Widgets inside Livewire components should use the Alpine components in
 * alpine-components.js; those clean up after themselves through destroy().
 *
 * Load order (resources/views/layouts/partials/head.blade.php):
 *   Herozi layout scripts → vendor libraries → this file →
 *   alpine-components.js → Livewire (injected at the end of <body>).
 */
(function () {
    'use strict';

    const BookDepot = (window.BookDepot = window.BookDepot || {});
    BookDepot.assets = BookDepot.assets || {};

    /** When the browser last really loaded a page, and how many in-app switches happened since. */
    BookDepot.stats = { loadedAt: new Date(), switches: 0 };

    /* ------------------------------------------------------------------ *
     * Helpers shared with alpine-components.js
     * ------------------------------------------------------------------ */

    let colorProbe = null;

    /**
     * Read a colour CSS custom property from <html> and return it as
     * "#rrggbb" (or "rgba(r, g, b, a)" when translucent). "13, 110, 253"
     * triplets are accepted too. Normalising matters: Herozi's dark theme
     * has values like "rgb(62.9, 62.05, 69.7)" from Sass colour maths, and
     * ApexCharts' colour parser throws on decimal channels.
     */
    BookDepot.cssColor = function (variable) {
        let value = getComputedStyle(document.documentElement).getPropertyValue(variable).trim();
        if (/^\d{1,3}(\.\d+)?,\s*\d{1,3}(\.\d+)?,\s*\d{1,3}(\.\d+)?$/.test(value)) {
            value = `rgb(${value})`;
        }
        if (!value) {
            return value;
        }
        colorProbe = colorProbe || document.createElement('canvas').getContext('2d');
        const sentinel = '#010203';
        colorProbe.fillStyle = sentinel;
        colorProbe.fillStyle = value; // ignored by the canvas if it isn't a valid colour
        const normalised = colorProbe.fillStyle;
        return normalised === sentinel && value.toLowerCase() !== sentinel ? value : normalised;
    };

    /**
     * Deep-copy chart/widget options, replacing any string that starts with
     * "--bs-" by the current value of that CSS variable. Functions (e.g. label
     * formatters) are kept as they are.
     */
    BookDepot.resolveCssVars = function resolve(value) {
        if (typeof value === 'string') {
            return value.startsWith('--bs-') ? BookDepot.cssColor(value) : value;
        }
        if (Array.isArray(value)) {
            return value.map(resolve);
        }
        if (value && typeof value === 'object' && Object.getPrototypeOf(value) === Object.prototype) {
            const copy = {};
            Object.keys(value).forEach((key) => {
                copy[key] = resolve(value[key]);
            });
            return copy;
        }
        return value;
    };

    /** Deep-merge plain objects (arrays and other values in `extra` replace those in `base`). */
    BookDepot.merge = function merge(base, extra) {
        const isPlain = (v) => v && typeof v === 'object' && Object.getPrototypeOf(v) === Object.prototype;
        const result = Object.assign({}, base);
        Object.keys(extra || {}).forEach((key) => {
            result[key] = isPlain(base[key]) && isPlain(extra[key]) ? merge(base[key], extra[key]) : extra[key];
        });
        return result;
    };

    /**
     * Load a heavy library on demand, once. Its URL comes from
     * BookDepot.assets (set in the layout's <head>), e.g. BookDepot.assets.apexcharts.
     */
    const LIBRARY_GLOBALS = { apexcharts: 'ApexCharts' };
    const pendingLibraries = {};

    BookDepot.loadLibrary = function (name) {
        const globalName = LIBRARY_GLOBALS[name];
        if (globalName && window[globalName]) {
            return Promise.resolve(window[globalName]);
        }
        if (!pendingLibraries[name]) {
            pendingLibraries[name] = new Promise((resolve, reject) => {
                const url = BookDepot.assets[name];
                if (!url) {
                    reject(new Error(`BookDepot: no asset URL registered for "${name}"`));
                    return;
                }
                const script = document.createElement('script');
                script.src = url;
                script.onload = () => resolve(globalName ? window[globalName] : undefined);
                script.onerror = () => {
                    delete pendingLibraries[name];
                    reject(new Error(`BookDepot: failed to load ${url}`));
                };
                document.head.appendChild(script);
            });
        }
        return pendingLibraries[name];
    };

    /* ------------------------------------------------------------------ *
     * Toasts and confirmations (SweetAlert2)
     *
     * From Livewire:   $this->dispatch('toast', message: 'Saved', type: 'success');
     * After redirect:  session()->flash('toast', ['message' => 'Saved']);  (layouts render it)
     * Confirm first:   x-on:click="BookDepot.confirm({ title: 'Suspend shop?' }).then(ok => ok && $wire.suspend())"
     * ------------------------------------------------------------------ */

    BookDepot.toast = function ({ message, type = 'success' } = {}) {
        if (!window.Swal || !message) {
            return;
        }
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: type,
            title: message,
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
        });
    };

    /** Resolves to true when the user confirms. */
    BookDepot.confirm = function ({ title = 'Are you sure?', text = '', confirmText = 'Yes, continue', icon = 'warning', danger = true } = {}) {
        if (!window.Swal) {
            return Promise.resolve(window.confirm(title));
        }
        return Swal.fire({
            title,
            text,
            icon,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            focusCancel: danger,
            buttonsStyling: false,
            customClass: {
                confirmButton: danger ? 'btn btn-danger' : 'btn btn-primary',
                cancelButton: 'btn btn-light me-2',
            },
        }).then((result) => result.isConfirmed);
    };

    window.addEventListener('toast', (event) => BookDepot.toast(event.detail || {}));

    /**
     * When a Livewire update is refused: 401 (signed out, deactivated, shop
     * suspended, support session ended) reloads the page, which redirects
     * to the right login screen; 403 shows a toast instead of Livewire's raw
     * error popup.
     */
    document.addEventListener('livewire:init', () => {
        Livewire.interceptRequest(({ onError }) => {
            onError(({ response, preventDefault }) => {
                if (response.status === 401) {
                    preventDefault();
                    window.location.reload();
                } else if (response.status === 403) {
                    preventDefault();
                    BookDepot.toast({ type: 'error', message: 'You don’t have permission to do that.' });
                }
            });
        });
    });

    /* ------------------------------------------------------------------ *
     * Hooks Herozi's layout.js expects (normally defined in sidebar.js,
     * which this app doesn't load).
     * ------------------------------------------------------------------ */

    window.dropdownInit = function () {
        // Sidebar submenus are handled by the delegated click handler below.
    };

    window.findActiveMenu = function () {
        syncActiveMenu();
    };

    /* ------------------------------------------------------------------ *
     * Sidebar: submenu toggling and active item
     * ------------------------------------------------------------------ */

    function mainLayout() {
        return document.documentElement.getAttribute('data-main-layout') || sessionStorage.getItem('data-main-layout');
    }

    function onSidebarClick(event) {
        const link = event.target.closest('.app-sidebar-menu .side-menu__item');
        if (!link) {
            return;
        }
        const item = link.closest('.slide');
        const submenu = item ? item.querySelector(':scope > .slide-menu') : null;
        if (!submenu) {
            return; // A real page link: wire:navigate takes it from here.
        }

        event.preventDefault();
        item.parentElement.querySelectorAll(':scope > .slide.open-menu').forEach((sibling) => {
            if (sibling !== item) {
                sibling.classList.remove('open-menu');
            }
        });
        if (mainLayout() === 'two-column') {
            item.classList.add('open-menu');
        } else {
            item.classList.toggle('open-menu');
        }
    }

    /** In flyout layouts (horizontal, small-icon…), a click outside the menu closes open submenus. */
    function onOutsideMenuClick(event) {
        if (['vertical', 'close-sidebar', 'two-column'].includes(mainLayout())) {
            return;
        }
        if (event.target.closest('.app-sidebar-menu .slide')) {
            return;
        }
        document.querySelectorAll('.app-sidebar-menu .slide.open-menu').forEach((item) => {
            item.classList.remove('open-menu');
        });
    }

    function normalisePath(path) {
        return path.replace(/\/+$/, '') || '/';
    }

    /**
     * Highlight the menu link that best matches the current URL and open its
     * parent groups. A link matches when its path equals the current path or
     * is a parent of it (so /products/12/edit highlights "Products"); the most
     * specific match wins. Add data-active-exact to a link (e.g. Dashboard) to
     * only match its exact path.
     */
    function syncActiveMenu() {
        const current = normalisePath(window.location.pathname);

        document.querySelectorAll('.app-sidebar-menu').forEach((menu) => {
            let best = null;
            let bestScore = -1;

            menu.querySelectorAll('.side-menu__item').forEach((link) => {
                link.classList.remove('active');
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) {
                    return;
                }
                let path;
                try {
                    path = normalisePath(new URL(href, window.location.origin).pathname);
                } catch (error) {
                    return;
                }
                const exact = path === current;
                const parent = !link.hasAttribute('data-active-exact') && path !== '/' && current.startsWith(path + '/');
                if (!exact && !parent) {
                    return;
                }
                const score = path.length * 2 + (exact ? 1 : 0);
                if (score > bestScore) {
                    best = link;
                    bestScore = score;
                }
            });

            menu.querySelectorAll('.slide.open-menu').forEach((item) => item.classList.remove('open-menu'));
            if (best) {
                best.classList.add('active');
                openParentGroups(best);
            }
        });
    }

    function openParentGroups(link) {
        const expand = ['vertical', 'two-column'].includes(mainLayout());
        let submenu = link.closest('.slide-menu');
        while (submenu) {
            const parentItem = submenu.parentElement;
            if (expand) {
                parentItem.classList.add('open-menu');
            }
            if (submenu.previousElementSibling) {
                submenu.previousElementSibling.classList.add('active');
            }
            submenu = parentItem.parentElement ? parentItem.parentElement.closest('.slide-menu') : null;
        }
    }

    function scrollActiveMenuIntoView() {
        const active = document.querySelector('.app-sidebar .side-menu__item.active');
        if (active) {
            active.scrollIntoView({ block: 'center' });
        }
    }

    /* ------------------------------------------------------------------ *
     * Sidebar: its own scrollbar
     * ------------------------------------------------------------------ */

    /** Layouts where the menu scrolls inside a full-height sidebar; the others show submenus as pop-outs. */
    const SCROLLING_LAYOUTS = ['vertical', 'two-column'];

    /**
     * Give the desktop sidebar menu a SimpleBar scrollbar in the full-height
     * layouts, and take it off again in the others: SimpleBar hides whatever
     * overflows the menu, which would clip their pop-out submenus.
     *
     * Herozi only did this on the first page load, so a sidebar that
     * wire:navigate draws later (leaving the full-screen till, which has none)
     * couldn't scroll. This runs on every page and whenever the layout changes,
     * and does nothing when the sidebar is already right. Returns true when it
     * has just set up a scrollbar.
     */
    function syncSidebarScroll() {
        const menu = document.getElementById('sidebarMenu');
        if (!menu || !window.SimpleBar) {
            return false;
        }
        const instance = SimpleBar.instances.get(menu);
        const wanted = SCROLLING_LAYOUTS.includes(mainLayout());

        if (wanted && !instance) {
            menu.classList.add('simplebar');
            // Reuses SimpleBar markup the element may still have. Livewire keeps the
            // scroll position of elements marked wire:navigate:scroll across page switches.
            new SimpleBar(menu).getScrollElement()?.setAttribute('wire:navigate:scroll', '');
            return true;
        }
        if (!wanted && (instance || menu.querySelector(':scope > .simplebar-wrapper'))) {
            instance?.unMount();
            // Put the menu back as it was: SimpleBar leaves its wrappers behind,
            // and its data-simplebar attribute would start it again the next
            // time the element is moved (as @persist does on every page switch).
            const content = menu.querySelector('.simplebar-content');
            if (content) {
                menu.replaceChildren(...content.childNodes);
            }
            menu.classList.remove('simplebar');
            menu.removeAttribute('data-simplebar');
        }
        return false;
    }

    /** Collapsing the sidebar, the theme settings and resizing the window all change data-main-layout. */
    function watchSidebarLayout() {
        let queued = false;
        new MutationObserver(() => {
            if (queued) {
                return;
            }
            queued = true;
            requestAnimationFrame(() => {
                queued = false;
                syncSidebarScroll();
            });
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-main-layout'] });
    }

    BookDepot.syncSidebarScroll = syncSidebarScroll;

    /* ------------------------------------------------------------------ *
     * Header and other persistent controls (delegated, bound once)
     * ------------------------------------------------------------------ */

    function onDocumentClick(event) {
        onSidebarClick(event);
        onOutsideMenuClick(event);

        if (event.target.closest('[data-action="fullscreen"]')) {
            toggleFullscreen();
        }

        if (event.target.closest('.horizontal-overlay')) {
            const toggle = document.querySelector('.small-screen-horizontal-toggle');
            if (toggle) {
                toggle.click();
            }
        }

        if (event.target.closest('#progress-scroll')) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        const passwordToggle = event.target.closest('.toggle-password');
        if (passwordToggle) {
            togglePasswordVisibility(passwordToggle);
        }
    }

    function toggleFullscreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen?.();
        } else {
            document.documentElement.requestFullscreen?.();
        }
    }

    function onFullscreenChange() {
        const active = Boolean(document.fullscreenElement);
        document.querySelectorAll('[data-action="fullscreen"]').forEach((button) => {
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    }

    /** Herozi markup: <input> followed by <button class="toggle-password"><i class="toggle-icon"></i></button>. */
    function togglePasswordVisibility(button) {
        const input = button.previousElementSibling;
        if (!input || input.tagName !== 'INPUT') {
            return;
        }
        const visible = input.getAttribute('type') === 'text';
        input.setAttribute('type', visible ? 'password' : 'text');
        const icon = button.querySelector('.toggle-icon');
        if (icon) {
            icon.classList.toggle('ri-eye-off-line', visible);
            icon.classList.toggle('ri-eye-line', !visible);
        }
    }

    /** Herozi's circular scroll-to-top progress button. */
    const SCROLL_CIRCLE_LENGTH = 282.6; // 2 × π × r, with r = 45

    function updateScrollProgress() {
        const wrap = document.getElementById('progress-scroll');
        if (!wrap) {
            return;
        }
        const circle = wrap.querySelector('.progress');
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        if (circle) {
            circle.style.strokeDasharray = `${SCROLL_CIRCLE_LENGTH} ${SCROLL_CIRCLE_LENGTH}`;
            const ratio = scrollable > 0 ? window.scrollY / scrollable : 0;
            circle.style.strokeDashoffset = String(SCROLL_CIRCLE_LENGTH - ratio * SCROLL_CIRCLE_LENGTH);
        }
        wrap.classList.toggle('active-progress', window.scrollY > 200);
    }

    /**
     * Keep Herozi's theme attributes on <html> across page switches.
     *
     * On wire:navigate, Livewire copies the new page's <html> attributes and
     * removes every other attribute. Herozi keeps its theme state
     * (data-bs-theme, data-main-layout, data-sidebar, dir, auth_layout…) as
     * <html> attributes set by JavaScript, so every page switch would wipe
     * them: dark mode would switch off and the sidebar mode would reset.
     * The server-rendered <html> only carries class and lang, and nothing in
     * the app removes the others, so any other removal is undone at once.
     * MutationObserver callbacks run before the browser paints, so the page
     * never flashes.
     */
    const SERVER_HTML_ATTRIBUTES = ['class', 'lang', 'style'];

    function guardHtmlAttributes() {
        const html = document.documentElement;
        new MutationObserver((mutations) => {
            mutations.forEach(({ attributeName, oldValue }) => {
                if (SERVER_HTML_ATTRIBUTES.includes(attributeName) || oldValue === null) {
                    return;
                }
                if (!html.hasAttribute(attributeName)) {
                    html.setAttribute(attributeName, oldValue);
                }
            });
        }).observe(html, { attributes: true, attributeOldValue: true });
    }

    /**
     * Fire one "bookdepot:theme-changed" event when light/dark mode or the
     * theme colour really changes (not when an attribute is only removed and
     * restored during a page switch).
     */
    function watchThemeChanges() {
        const html = document.documentElement;
        const currentTheme = () => `${html.getAttribute('data-bs-theme')}|${html.getAttribute('data-theme-color')}`;
        let lastTheme = currentTheme();
        let queued = false;

        new MutationObserver(() => {
            if (queued) {
                return;
            }
            queued = true;
            requestAnimationFrame(() => {
                queued = false;
                const theme = currentTheme();
                if (theme !== lastTheme) {
                    lastTheme = theme;
                    window.dispatchEvent(new CustomEvent('bookdepot:theme-changed'));
                }
            });
        }).observe(html, { attributes: true, attributeFilter: ['data-bs-theme', 'data-theme-color'] });
    }

    /* ------------------------------------------------------------------ *
     * Page lifecycle
     * ------------------------------------------------------------------ */

    /** Elements inside @persist blocks survive navigation; everything else belongs to the page. */
    function belongsToPage(element) {
        return !element.closest('[x-persist]');
    }

    function initPageWidgets() {
        if (window.bootstrap) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => bootstrap.Tooltip.getOrCreateInstance(el));
            document.querySelectorAll('[data-bs-toggle="popover"]').forEach((el) => bootstrap.Popover.getOrCreateInstance(el));
        }
        if (window.SimpleBar) {
            document.querySelectorAll('[data-simplebar]').forEach((el) => {
                if (!SimpleBar.instances.has(el)) {
                    new SimpleBar(el);
                }
            });
        }
        updateScrollProgress();
    }

    const DISPOSABLE_COMPONENTS = [
        ['[data-bs-toggle="tooltip"]', 'Tooltip'],
        ['[data-bs-toggle="popover"]', 'Popover'],
        ['[data-bs-toggle="dropdown"]', 'Dropdown'],
        ['.modal', 'Modal'],
        ['.offcanvas', 'Offcanvas'],
        ['.collapse', 'Collapse'],
        ['.toast', 'Toast'],
    ];

    function teardownPage() {
        BookDepot.stats.switches += 1;

        if (window.Swal && Swal.isVisible()) {
            Swal.close();
        }

        if (window.bootstrap) {
            // Dispose Bootstrap instances owned by the outgoing page. Bootstrap
            // keeps instances in a Map keyed by element, so without this they
            // (and their document-level listeners) would outlive the page.
            DISPOSABLE_COMPONENTS.forEach(([selector, name]) => {
                document.querySelectorAll(selector).forEach((el) => {
                    if (!belongsToPage(el)) {
                        return;
                    }
                    const instance = bootstrap[name].getInstance(el);
                    if (instance) {
                        try {
                            instance.dispose();
                        } catch (error) {
                            // Already half-torn-down; nothing left to clean.
                        }
                    }
                });
            });

            // Close persistent overlays: the mobile sidebar and header dropdowns.
            const mobileSidebar = document.getElementById('smallScreenSidebar');
            if (mobileSidebar) {
                bootstrap.Offcanvas.getInstance(mobileSidebar)?.hide();
            }
            document.querySelectorAll('[x-persist] [data-bs-toggle="dropdown"]').forEach((toggle) => {
                bootstrap.Dropdown.getInstance(toggle)?.hide();
            });
        }

        document.querySelector('.app-sidebar.show')?.classList.remove('show');
        document.querySelector('.horizontal-overlay.show')?.classList.remove('show');
    }

    let firstPage = true;
    const readyBodies = new WeakSet();

    /**
     * Runs once per page: on first load (DOMContentLoaded) and after each
     * wire:navigate, including Back/Forward. Livewire swaps in a new <body>
     * element every time, so remembering which <body> elements were set up
     * tells us whether this page still needs it. (A data attribute on <body>
     * wouldn't work: Livewire caches the page's HTML for the Back button, and
     * the restored page would look as if it had already been set up.)
     */
    function onPageReady() {
        if (readyBodies.has(document.body)) {
            return;
        }
        readyBodies.add(document.body);

        syncActiveMenu();
        const newScrollbar = syncSidebarScroll();
        initPageWidgets();

        // A sidebar that was kept from the last page stays where it was scrolled to.
        if (firstPage || newScrollbar) {
            firstPage = false;
            setTimeout(scrollActiveMenuIntoView, 300);
        }
    }

    /* ------------------------------------------------------------------ *
     * Wiring
     * ------------------------------------------------------------------ */

    document.addEventListener('click', onDocumentClick);
    document.addEventListener('fullscreenchange', onFullscreenChange);
    window.addEventListener('scroll', updateScrollProgress, { passive: true });
    guardHtmlAttributes();
    watchThemeChanges();
    watchSidebarLayout();

    document.addEventListener('DOMContentLoaded', onPageReady);
    // Deferred to a microtask so guardHtmlAttributes() has restored Herozi's
    // <html> attributes (its observer was queued first) before the menu sync
    // reads data-main-layout.
    document.addEventListener('livewire:navigated', () => queueMicrotask(onPageReady));
    document.addEventListener('livewire:navigating', teardownPage);

    BookDepot.syncActiveMenu = syncActiveMenu;
})();
