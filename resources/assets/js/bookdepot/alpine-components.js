/**
 * Alpine components and directives wrapping Herozi's JavaScript widgets.
 *
 * Each one creates its widget in init() and destroys it in destroy() (or an
 * Alpine cleanup callback), so widgets survive Livewire re-renders and
 * wire:navigate page switches without leaking or starting twice.
 *
 * Put wire:ignore on the wrapper so Livewire's DOM diffing leaves the widget's
 * own markup alone:
 *
 *   <div wire:ignore x-data="apexChart({ chart: { type: 'area', height: 300 }, series: [...] })"></div>
 *
 *   <div wire:ignore x-data="choices({ placeholderValue: 'Choose…' })">
 *       <select wire:model.live="categoryId">…</select>
 *   </div>
 *
 *   <div wire:ignore x-data="datePicker()">
 *       <input type="text" class="form-control" wire:model.blur="date">
 *   </div>
 *
 *   <button x-tooltip="'Delete item'">…</button>
 *
 * Chart and widget options may use CSS variable names such as '--bs-primary'
 * anywhere a colour is expected; they're resolved when the widget renders and
 * again when light/dark mode changes.
 */
document.addEventListener('alpine:init', () => {
    const BookDepot = window.BookDepot;

    /* ------------------------------------------------------------------ *
     * x-tooltip — Bootstrap tooltip. The expression is optional; without it
     * the element's title attribute is used. The text stays reactive.
     * ------------------------------------------------------------------ */
    Alpine.directive('tooltip', (el, { expression }, { evaluateLater, effect, cleanup }) => {
        const tooltip = bootstrap.Tooltip.getOrCreateInstance(el);

        if (expression) {
            const getTitle = evaluateLater(expression);
            effect(() => {
                getTitle((title) => tooltip.setContent({ '.tooltip-inner': String(title ?? '') }));
            });
        }

        cleanup(() => tooltip.dispose());
    });

    /* ------------------------------------------------------------------ *
     * apexChart(options) — ApexCharts, loaded on first use.
     * `options` may also be a function returning the options object.
     * Call updateSeries(series) (e.g. from a Livewire event) to refresh data.
     * ------------------------------------------------------------------ */
    const chartDefaults = () => ({
        chart: {
            fontFamily: 'inherit',
            foreColor: '--bs-secondary-color',
            toolbar: { show: false },
            zoom: { enabled: false },
        },
        grid: { borderColor: '--bs-border-color', strokeDashArray: 4 },
        dataLabels: { enabled: false },
        legend: { labels: { colors: '--bs-body-color' } },
        tooltip: { theme: document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light' },
    });

    Alpine.data('apexChart', (options = {}) => {
        // Kept outside Alpine's reactive state on purpose: proxying a chart
        // instance would slow it down and can break its internals.
        let chart = null;
        let element = null;
        let destroyed = false;

        const render = async () => {
            await BookDepot.loadLibrary('apexcharts');
            if (destroyed || !element) {
                return;
            }
            const userOptions = typeof options === 'function' ? options() : options;
            if (chart) {
                chart.destroy();
            }
            chart = new ApexCharts(element, BookDepot.resolveCssVars(BookDepot.merge(chartDefaults(), userOptions)));
            await chart.render();
        };

        const onThemeChange = () => render();

        return {
            init() {
                element = this.$el;
                render().catch((error) => console.error(error));
                window.addEventListener('bookdepot:theme-changed', onThemeChange);
            },
            updateSeries(series) {
                if (chart) {
                    chart.updateSeries(series);
                }
            },
            destroy() {
                destroyed = true;
                window.removeEventListener('bookdepot:theme-changed', onThemeChange);
                if (chart) {
                    chart.destroy();
                }
                chart = null;
                element = null;
            },
        };
    });

    /* ------------------------------------------------------------------ *
     * choices(config) — Choices.js on the <select> inside the wrapper.
     * wire:model on the <select> keeps working (single or multiple).
     *
     * Two Choices.js v11 quirks are handled here:
     *  - Choices fires `change` as a CustomEvent with detail { value }, and
     *    Alpine's x-model (which wire:model uses) takes a CustomEvent's
     *    detail as the new value, so Livewire would receive an object. The
     *    CustomEvent is swallowed and a plain `change` event re-fired, so
     *    the model reads the select's real value (an array when multiple).
     *  - Choices reads labels from option.innerHTML, which is already
     *    escaped, then escapes it again ("Pens &amp; pencils"). allowHTML is
     *    on because the labels can only come from server-rendered <option>
     *    elements: Blade escapes them and <option> can't hold markup, so
     *    nothing user-supplied is ever inserted as HTML. Don't pass raw
     *    user text through setChoices() with this component.
     * ------------------------------------------------------------------ */
    Alpine.data('choices', (config = {}) => {
        let instance = null;
        let select = null;

        const forwardPlainChange = (event) => {
            if (event instanceof CustomEvent) {
                event.stopImmediatePropagation();
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        return {
            init() {
                select = this.$el.matches('select') ? this.$el : this.$el.querySelector('select');
                if (!select || !window.Choices) {
                    return;
                }
                // Registered before Alpine binds wire:model on the <select>, and in
                // the capture phase, so it always runs before the model listener.
                select.addEventListener('change', forwardPlainChange, { capture: true });
                instance = new Choices(select, Object.assign({
                    allowHTML: true,
                    shouldSort: false,
                    itemSelectText: '',
                    searchPlaceholderValue: 'Search…',
                }, config));
            },
            destroy() {
                if (instance) {
                    instance.destroy();
                }
                if (select) {
                    select.removeEventListener('change', forwardPlainChange, { capture: true });
                }
                instance = null;
                select = null;
            },
        };
    });

    /* ------------------------------------------------------------------ *
     * datePicker(config) — Air Datepicker on the <input> inside the wrapper.
     * Selecting a date fires input/change events, so wire:model updates.
     * Default display format is dd/MM/yyyy, weeks start on Monday.
     * ------------------------------------------------------------------ */
    const airDatepickerEnglish = {
        days: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        daysShort: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        daysMin: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
        months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        today: 'Today',
        clear: 'Clear',
        dateFormat: 'dd/MM/yyyy',
        timeFormat: 'hh:mm AA',
        firstDay: 1,
    };

    Alpine.data('datePicker', (config = {}) => {
        let picker = null;

        return {
            init() {
                const input = this.$el.matches('input') ? this.$el : this.$el.querySelector('input');
                if (!input || !window.AirDatepicker) {
                    return;
                }
                const userOnSelect = config.onSelect;
                picker = new AirDatepicker(input, Object.assign({
                    locale: airDatepickerEnglish,
                    autoClose: true,
                    buttons: ['today', 'clear'],
                }, config, {
                    onSelect(args) {
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                        if (typeof userOnSelect === 'function') {
                            userOnSelect(args);
                        }
                    },
                }));
            },
            destroy() {
                if (picker) {
                    picker.destroy();
                }
                picker = null;
            },
        };
    });

    /* ------------------------------------------------------------------ *
     * picturePicker — uploads a picture into a Livewire file property.
     * Photos are shrunk in the browser first (longest side 1600 px, JPEG,
     * the right way up), so a phone photo goes up in a moment even on
     * mobile data; the server shrinks it again (ProductImages).
     *
     *   <div x-data="picturePicker('picture')">
     *       <input type="file" accept="image/jpeg,image/png,image/webp" x-on:change="pick($event)">
     *       <span x-show="busy" x-text="progress + '%'"></span>
     *   </div>
     * ------------------------------------------------------------------ */
    const shrinkPhoto = async (file, maxSide = 1600) => {
        if (!window.createImageBitmap) {
            return file;
        }
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size < 1500000) {
            bitmap.close?.();
            return file;
        }
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.88));
        return blob ? new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    };

    Alpine.data('picturePicker', (model) => ({
        busy: false,
        progress: 0,
        error: '',

        async pick(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file) {
                return;
            }
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                this.error = 'Choose a JPG, PNG or WebP picture.';
                return;
            }
            this.error = '';
            this.busy = true;
            this.progress = 0;
            const upload = await shrinkPhoto(file).catch(() => file);
            this.$wire.upload(model, upload,
                () => { this.busy = false; },
                () => { this.busy = false; this.error = 'The picture couldn’t be uploaded. Try again.'; },
                (event) => { this.progress = event.detail.progress; });
        },
    }));
});
