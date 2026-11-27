/**
 * BookDepot till (point of sale).
 *
 * The cart lives here in the browser, so scanning and typing never wait for
 * the server. The Livewire component App\Livewire\Shop\Pos\Terminal answers
 * questions (items, customers, class sets, invoices, held carts, PINs) and
 * checks the finished cart out; the server works every total out again and
 * refuses the sale if it differs.
 *
 * PosMath repeats App\Services\Sales\SaleMath step for step in whole paisa
 * (BigInt), so the till shows exactly what will be saved. Change both
 * together.
 */
(() => {
    'use strict';

    const PosMath = {
        /** "1,250.5" → 125050n at scale 2, rounding half up. null when it isn't a number. */
        units(value, scale) {
            let text = String(value ?? '').replace(/,/g, '').trim();
            if (text === '') {
                return 0n;
            }
            if (!/^\d*\.?\d*$/.test(text) || text === '.') {
                return null;
            }
            let [whole, fraction = ''] = text.split('.');
            whole = whole === '' ? '0' : whole;
            const dropped = fraction.slice(scale);
            fraction = fraction.slice(0, scale).padEnd(scale, '0');
            let result = BigInt(whole) * 10n ** BigInt(scale) + BigInt(fraction === '' ? '0' : fraction);
            if (dropped !== '' && Number(dropped[0]) >= 5) {
                result += 1n;
            }
            return result;
        },

        /** a ÷ b rounded half up (a, b ≥ 0). */
        roundDiv(a, b) {
            const quotient = a / b;
            return (a % b) * 2n >= b ? quotient + 1n : quotient;
        },

        /** 125050n → "1250.50" */
        rupees(paisa) {
            const negative = paisa < 0n;
            const value = negative ? -paisa : paisa;
            return (negative ? '-' : '') + (value / 100n).toString() + '.' + (value % 100n).toString().padStart(2, '0');
        },

        /** "Rs. 1,250" or "Rs. 1,250.50", like the money() helper. */
        money(paisa, symbol = true) {
            if (paisa === null || paisa === undefined) {
                return '—';
            }
            const negative = paisa < 0n;
            const value = negative ? -paisa : paisa;
            const whole = (value / 100n).toLocaleString('en-US');
            const fraction = value % 100n;
            return (negative ? '-' : '') + (symbol ? 'Rs. ' : '') + whole + (fraction === 0n ? '' : '.' + fraction.toString().padStart(2, '0'));
        },

        /** quantity × price to the paisa. */
        gross(quantity, price) {
            const q = this.units(quantity, 3);
            const p = this.units(price, 2);
            return q === null || p === null ? null : this.roundDiv(q * p, 1000n);
        },

        /** A discount typed as "50" or "10%" of base (paisa). null when it isn't valid. */
        discount(input, base) {
            const text = String(input ?? '').trim();
            if (text === '') {
                return 0n;
            }
            if (text.endsWith('%')) {
                const percent = this.units(text.slice(0, -1), 2);
                return percent === null ? null : this.roundDiv(base * percent, 10000n);
            }
            return this.units(text, 2);
        },

        /** Shares amount over weights by largest remainder (as SaleMath::share). */
        share(amount, weights) {
            const total = weights.reduce((sum, weight) => sum + weight, 0n);
            if (amount === 0n || total === 0n) {
                return weights.map(() => 0n);
            }
            const shares = [];
            const remainders = [];
            let given = 0n;
            weights.forEach((weight, i) => {
                const product = amount * weight;
                shares[i] = product / total;
                remainders[i] = product % total;
                given += shares[i];
            });
            const order = weights.map((_, i) => i).sort((a, b) => (remainders[b] > remainders[a] ? 1 : remainders[b] < remainders[a] ? -1 : a - b));
            const left = Number(amount - given);
            order.slice(0, left).forEach((i) => { shares[i] += 1n; });
            return shares;
        },

        /**
         * lines: [{quantity, price, discount (paisa), rate}] → per-line and
         * bill totals in paisa, or {error} when something can't be worked out.
         */
        totals(lines, billDiscount, inclusive) {
            const rows = [];
            for (const line of lines) {
                const gross = this.gross(line.quantity, line.price);
                const rate = this.units(line.rate, 2);
                if (gross === null || rate === null || line.discount === null) {
                    return { error: 'Check the quantities, prices and discounts.' };
                }
                if (line.discount > gross) {
                    return { error: 'A discount is more than its line.' };
                }
                rows.push({ gross, discount: line.discount, lineTotal: gross - line.discount, rate });
            }
            const subtotal = rows.reduce((sum, row) => sum + row.lineTotal, 0n);
            if (billDiscount === null || billDiscount > subtotal) {
                return { error: 'The discount is more than the bill.' };
            }
            const shares = this.share(billDiscount, rows.map((row) => row.lineTotal));
            let tax = 0n;
            let gross = 0n;
            rows.forEach((row, i) => {
                const taxable = row.lineTotal - shares[i];
                row.share = shares[i];
                row.tax = inclusive ? this.roundDiv(taxable * row.rate, 10000n + row.rate) : this.roundDiv(taxable * row.rate, 10000n);
                row.net = inclusive ? taxable - row.tax : taxable;
                tax += row.tax;
                gross += row.gross;
            });
            const afterDiscount = subtotal - billDiscount;
            return { rows, gross, subtotal, discount: billDiscount, tax, total: inclusive ? afterDiscount : afterDiscount + tax };
        },
    };

    window.BookDepot = Object.assign(window.BookDepot || {}, { PosMath });

    const uuid = () => (window.crypto?.randomUUID ? window.crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = (Math.random() * 16) | 0;
            return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
        }));
    let keys = 0;
    const key = () => `k${Date.now().toString(36)}${(keys++).toString(36)}`;
    const toast = (message, type = 'success') => window.BookDepot?.toast?.({ message, type });

    document.addEventListener('alpine:init', () => {
        window.Alpine.data('posTerminal', (config) => {
            // Alpine resolves $el, $root and $wire from the element that ran an action; after a modal
            // closes that element is gone, so the till keeps its own element and Livewire component here.
            let root = null;
            let wire = null;
            // $wire isn't ready yet when init() runs, so the component is looked up on first use.
            const live = () => {
                if (!wire) {
                    let el = root;
                    while (el && !el.hasAttribute('wire:id')) {
                        el = el.parentElement;
                    }
                    const id = el?.getAttribute('wire:id');
                    wire = id ? window.Livewire.find(id) : null;
                }
                return wire;
            };

            return {
            config,
            uuid: uuid(),
            customer: config.walkIn,
            lines: [],
            returns: [],
            returnSale: null,
            returnValue: { total: 0n, amounts: [], pending: false, error: '' },
            discountInput: '',
            taxRate: '',
            showTax: false,
            payments: [],
            credit: '',
            note: '',
            showNote: false,
            approvals: [],
            busy: false,
            error: '',
            result: null,
            returnMode: false,
            held: config.held,
            modal: null,
            calc: { rows: {}, items: 0, gross: 0n, subtotal: 0n, discount: 0n, tax: 0n, total: 0n, net: 0n, paid: 0n, credit: 0n, cash: 0n, remaining: 0n, change: 0n, error: '' },

            customerSearch: '',
            customerResults: [],
            customerBusy: false,
            newCustomer: null,
            sets: [],
            setsBusy: false,
            heldList: [],
            holdLabel: '',
            invoiceNumber: '',
            foundSale: null,
            foundError: '',
            returnPick: {},
            pin: '',
            pinError: '',
            approval: null,
            _layout: null,
            _returnTimer: null,

            /** The cart is kept in this browser tab's session storage, so a refresh doesn't lose it. */
            get storageKey() {
                return `bookdepot.pos.${config.shift?.id ?? 0}`;
            },

            persist() {
                const state = { uuid: this.uuid, customer: this.customer, lines: this.lines, discountInput: this.discountInput, taxRate: this.taxRate, note: this.note };
                try {
                    if (this.lines.length && !this.result) {
                        sessionStorage.setItem(this.storageKey, JSON.stringify(state));
                    } else {
                        sessionStorage.removeItem(this.storageKey);
                    }
                } catch (e) {
                    // Storage full or blocked: the cart just isn't kept.
                }
            },

            restore() {
                try {
                    const state = JSON.parse(sessionStorage.getItem(this.storageKey) || 'null');
                    if (state?.lines?.length) {
                        Object.assign(this, { uuid: state.uuid, customer: state.customer, lines: state.lines, discountInput: state.discountInput || '', taxRate: state.taxRate || '', note: state.note || '' });
                        this.showTax = this.taxRate !== '';
                    }
                } catch (e) {
                    sessionStorage.removeItem(this.storageKey);
                }
            },

            init() {
                // Methods run from modals after they close, when Alpine's $root is gone; keep the till's own element.
                root = this.$el;
                this.restore();

                // Full width: shrink Herozi's sidebar to icons while the till is open.
                const html = document.documentElement;
                this._layout = html.getAttribute('data-main-layout');
                if (this._layout === 'vertical' && window.innerWidth >= 1200) {
                    html.setAttribute('data-main-layout', 'small-icon');
                }
                this._restoreLayout = () => {
                    if (this._layout && html.getAttribute('data-main-layout') !== this._layout) {
                        html.setAttribute('data-main-layout', this._layout);
                    }
                    document.removeEventListener('livewire:navigating', this._restoreLayout);
                };
                document.addEventListener('livewire:navigating', this._restoreLayout);
                this.$nextTick(() => this.focusSearch());

                if (config.returnNumber) {
                    this.openReturn();
                    this.invoiceNumber = config.returnNumber;
                    this.findInvoice();
                }
            },

            destroy() {
                this._restoreLayout?.();
            },

            // ── Working out ──────────────────────────────────────────────

            unitOf(line) {
                return line.units.find((unit) => unit.id === Number(line.unit_id)) || line.units[0];
            },

            listPrice(line) {
                const prices = this.unitOf(line).prices;
                return prices[this.customer.level] ?? prices.retail;
            },

            rateOf(line) {
                return this.taxRate !== '' ? this.taxRate : (line.tax_rate ?? '0');
            },

            /** Recalculates everything shown; run by x-effect whenever the cart changes. */
            recalc() {
                const included = this.lines.filter((line) => line.included);
                const prepared = included.map((line) => {
                    const gross = PosMath.gross(line.quantity, line.price);
                    return { quantity: line.quantity, price: line.price, rate: this.rateOf(line), discount: gross === null ? null : PosMath.discount(line.discount, gross) };
                });
                const subtotalGuess = prepared.reduce((sum, line) => {
                    const gross = PosMath.gross(line.quantity, line.price);
                    return sum + (gross === null || line.discount === null ? 0n : gross - line.discount);
                }, 0n);
                const billDiscount = PosMath.discount(this.discountInput, subtotalGuess);
                const math = included.length ? PosMath.totals(prepared, billDiscount, this.config.taxInclusive) : { rows: [], gross: 0n, subtotal: 0n, discount: 0n, tax: 0n, total: 0n };

                const rows = {};
                if (!math.error) {
                    included.forEach((line, i) => { rows[line.key] = math.rows[i]; });
                }

                const net = (math.error ? 0n : math.total) - this.returnValue.total;
                const amounts = this.payments.map((payment) => PosMath.units(payment.amount, 2));
                const paid = amounts.reduce((sum, amount) => sum + (amount ?? 0n), 0n);
                const cash = this.payments.reduce((sum, payment, i) => sum + (this.methodOf(payment.option) === 'cash' ? (amounts[i] ?? 0n) : 0n), 0n);
                const credit = PosMath.units(this.credit, 2) ?? 0n;
                const due = net < 0n ? -net : net;
                const remaining = due - paid - credit;

                let error = math.error || '';
                if (!error && amounts.some((amount) => amount === null)) {
                    error = 'Check the payment amounts.';
                }
                if (!error && billDiscount === null) {
                    error = 'Enter the discount like 50 or 10%.';
                }

                this.calc = {
                    rows,
                    items: included.length,
                    gross: math.gross ?? 0n,
                    subtotal: math.subtotal ?? 0n,
                    discount: math.discount ?? 0n,
                    tax: math.tax ?? 0n,
                    total: math.error ? 0n : math.total,
                    net,
                    paid,
                    cash,
                    credit,
                    remaining: remaining > 0n ? remaining : 0n,
                    change: remaining < 0n && net >= 0n ? -remaining : 0n,
                    over: remaining < 0n && (net < 0n || -remaining > cash),
                    error,
                };
            },

            money(paisa, symbol = true) {
                return PosMath.money(paisa, symbol);
            },

            rowAmount(line) {
                const row = this.calc.rows[line.key];
                return row ? PosMath.money(row.lineTotal, false) : '—';
            },

            rowDiscount(line) {
                return this.calc.rows[line.key]?.discount ?? 0n;
            },

            isPriceChanged(line) {
                return PosMath.units(line.price, 2) !== PosMath.units(this.listPrice(line), 2);
            },

            stockWarning(line) {
                if (!line.track_stock || this.config.allowNegative) {
                    return '';
                }
                const wanted = this.lines.filter((other) => other.included && other.variant_id === line.variant_id)
                    .reduce((sum, other) => sum + (Number(other.quantity) || 0) * Number(this.unitOf(other).factor), 0);
                return wanted > Number(line.on_hand) ? `Only ${Number(line.on_hand).toLocaleString('en-US')} ${line.base_short} in stock` : '';
            },

            methodOf(optionKey) {
                return this.config.options.find((option) => option.key === optionKey)?.method;
            },

            get isRefund() {
                return this.calc.net < 0n;
            },

            get cashOption() {
                return this.config.options.find((option) => option.method === 'cash');
            },

            get payOptions() {
                return this.isRefund ? this.config.options.filter((option) => option.method !== 'card') : this.config.options;
            },

            get isEmpty() {
                return this.lines.length === 0 && this.returns.length === 0;
            },

            get discountPercent() {
                const discount = Object.values(this.calc.rows).reduce((sum, row) => sum + row.discount, 0n) + this.calc.discount;
                if (discount === 0n || this.calc.gross === 0n) {
                    return 0;
                }
                return Number((discount * 10000n) / this.calc.gross) / 100;
            },

            // ── Items ────────────────────────────────────────────────────

            add(line) {
                if (this.result) {
                    this.newSale();
                }
                if (this.returnMode) {
                    this.addFreeReturn(line);
                    return;
                }
                const existing = !line.class_set_id && this.lines.find((other) => other.unit_id === line.unit_id && !other.class_set_id && !other.custom);
                if (existing) {
                    existing.quantity = String((Number(existing.quantity) || 0) + Number(line.quantity ?? 1));
                    this.flash(existing.key);
                } else {
                    const entry = {
                        ...line,
                        key: key(),
                        quantity: String(line.quantity ?? '1'),
                        discount: '',
                        price: '0',
                        custom: false,
                        included: !line.optional,
                        class_set_id: line.class_set_id ?? null,
                        set_title: line.set_title ?? null,
                        optional: !!line.optional,
                    };
                    entry.price = this.listPrice(entry);
                    this.lines.push(entry);
                    this.flash(entry.key);
                }
                this.error = '';
                this.$nextTick(() => this.focusSearch());
            },

            flash(lineKey) {
                this.$nextTick(() => {
                    const row = root.querySelector(`[data-line="${lineKey}"]`);
                    row?.scrollIntoView({ block: 'nearest' });
                    row?.classList.add('pos-flash');
                    setTimeout(() => row?.classList.remove('pos-flash'), 600);
                });
            },

            step(line, delta) {
                const next = (Number(line.quantity) || 0) + delta;
                line.quantity = String(Math.max(1, Math.round(next * 1000) / 1000));
            },

            changeUnit(line) {
                line.unit_id = Number(line.unit_id);
                line.price = this.listPrice(line);
                line.custom = false;
            },

            resetPrice(line) {
                line.price = this.listPrice(line);
                line.custom = false;
            },

            remove(index) {
                this.lines.splice(index, 1);
                this.focusSearch();
            },

            setCustomer(customer) {
                this.customer = customer;
                this.lines.forEach((line) => {
                    if (!line.custom) {
                        line.price = this.listPrice(line);
                    }
                });
                if (customer.is_walk_in) {
                    this.credit = '';
                }
                this.modal = null;
                this.focusSearch();
            },

            focusSearch() {
                this.$nextTick(() => root.querySelector('.pos-search input')?.focus());
            },

            // ── Customers ────────────────────────────────────────────────

            async openCustomer() {
                if (this.returnSale) {
                    toast(`The return is for ${this.customer.name}, the customer on ${this.returnSale.number}.`, 'info');
                    return;
                }
                this.modal = 'customer';
                this.newCustomer = null;
                this.customerSearch = '';
                await this.searchCustomers();
                this.$nextTick(() => this.$refs.customerSearch?.focus());
            },

            async searchCustomers() {
                this.customerBusy = true;
                this.customerResults = await live().customers(this.customerSearch);
                this.customerBusy = false;
            },

            startNewCustomer() {
                this.newCustomer = { name: this.customerSearch, phone: '', type: 'individual', error: '' };
                this.$nextTick(() => this.$refs.newCustomerName?.focus());
            },

            async saveNewCustomer() {
                const response = await live().addCustomer(this.newCustomer.name, this.newCustomer.phone, this.newCustomer.type);
                if (!response.ok) {
                    this.newCustomer.error = response.error;
                    return;
                }
                toast(`${response.customer.name} added.`);
                this.setCustomer(response.customer);
            },

            // ── Class sets ───────────────────────────────────────────────

            async openSets() {
                this.modal = 'sets';
                this.setsBusy = true;
                this.sets = await live().classSets(this.customer.is_walk_in ? null : this.customer.id);
                this.setsBusy = false;
            },

            async loadSet(id) {
                this.setsBusy = true;
                const lines = await live().classSetLines(id);
                this.setsBusy = false;
                this.modal = null;
                lines.forEach((line) => this.add(line));
                const optional = lines.filter((line) => line.optional).length;
                toast(`Added ${lines.length} items` + (optional ? ` (${optional} optional, unticked)` : '') + '.');
            },

            // ── Returns and exchanges ────────────────────────────────────

            openReturn() {
                this.modal = 'return';
                this.foundSale = null;
                this.foundError = '';
                this.invoiceNumber = '';
                this.returnPick = {};
                this.$nextTick(() => this.$refs.invoiceNumber?.focus());
            },

            async findInvoice() {
                this.foundError = '';
                const response = await live().findSale(this.invoiceNumber);
                if (!response.ok) {
                    this.foundError = response.error;
                    this.foundSale = null;
                    return;
                }
                if (this.returnSale && this.returnSale.id !== response.sale.id) {
                    this.foundError = `This cart is already returning items from ${this.returnSale.number}. Finish that first.`;
                    return;
                }
                if (this.returns.some((line) => !line.sale_item_id)) {
                    this.foundError = 'This cart has items returned without an invoice. Finish that first.';
                    return;
                }
                this.foundSale = response.sale;
                this.returnPick = {};
                response.sale.items.forEach((item) => { this.returnPick[item.sale_item_id] = ''; });
                if (!response.sale.items.length) {
                    this.foundError = `Everything on ${response.sale.number} has already been returned.`;
                }
            },

            pickAll() {
                this.foundSale.items.forEach((item) => { this.returnPick[item.sale_item_id] = item.returnable; });
            },

            addInvoiceReturns() {
                const sale = this.foundSale;
                const picked = sale.items.filter((item) => Number(this.returnPick[item.sale_item_id]) > 0);
                if (!picked.length) {
                    this.foundError = 'Enter how many of at least one item come back.';
                    return;
                }
                this.returnSale = { id: sale.id, number: sale.number };
                this.customer = sale.customer;
                this.lines.forEach((line) => { if (!line.custom) { line.price = this.listPrice(line); } });
                picked.forEach((item) => {
                    const existing = this.returns.find((line) => line.sale_item_id === item.sale_item_id);
                    if (existing) {
                        existing.quantity = String(this.returnPick[item.sale_item_id]);
                    } else {
                        this.returns.push({ key: key(), sale_item_id: item.sale_item_id, name: item.name, unit: item.unit, quantity: String(this.returnPick[item.sale_item_id]), max: item.returnable, unit_paid: item.unit_paid });
                    }
                });
                this.modal = null;
                this.refreshReturns();
                this.focusSearch();
            },

            startFreeReturn() {
                if (this.returnSale) {
                    this.foundError = `This cart is returning items from ${this.returnSale.number}; items without a receipt go in a separate return.`;
                    return;
                }
                this.returnMode = true;
                this.modal = null;
                this.focusSearch();
            },

            addFreeReturn(line) {
                const entry = { key: key(), unit_id: line.unit_id, units: line.units, name: line.name + (line.label ? ` — ${line.label}` : ''), quantity: '1', unit_price: '0' };
                entry.unit = this.unitOf(entry).name;
                entry.unit_price = this.listPrice(entry);
                this.returns.push(entry);
                this.refreshReturns();
                this.focusSearch();
            },

            removeReturn(index) {
                this.returns.splice(index, 1);
                if (!this.returns.length) {
                    this.returnSale = null;
                    this.returnMode = false;
                }
                this.refreshReturns();
            },

            refreshReturns() {
                clearTimeout(this._returnTimer);
                if (!this.returns.length) {
                    this.returnValue = { total: 0n, amounts: [], pending: false, error: '' };
                    return;
                }
                this.returnValue.pending = true;
                this._returnTimer = setTimeout(async () => {
                    const response = await live().returnValue(this.returnSale?.id ?? null, this.returns.map((line) => ({
                        sale_item_id: line.sale_item_id ?? null, unit_id: line.unit_id ?? null, quantity: line.quantity, unit_price: line.unit_price ?? null,
                    })));
                    this.returnValue = response?.ok
                        ? { total: PosMath.units(response.total, 2), amounts: response.amounts, pending: false, error: '' }
                        : { total: this.returnValue.total, amounts: this.returnValue.amounts, pending: false, error: response?.error || 'The return couldn’t be worked out. Change the quantity to try again.' };
                }, 350);
            },

            // ── Payments ─────────────────────────────────────────────────

            addPayment(option) {
                const existing = this.payments.find((payment) => payment.option === option.key);
                const amount = this.calc.remaining > 0n ? PosMath.rupees(this.calc.remaining) : '';
                if (existing) {
                    if (amount) {
                        existing.amount = PosMath.rupees((PosMath.units(existing.amount, 2) ?? 0n) + this.calc.remaining);
                    }
                } else {
                    this.payments.push({ option: option.key, amount, reference: '' });
                }
                this.$nextTick(() => {
                    const inputs = root.querySelectorAll('[data-payment-amount]');
                    const index = this.payments.findIndex((payment) => payment.option === option.key);
                    inputs[index]?.select();
                });
            },

            /** Quick cash buttons: the exact amount or a round note. */
            tender(paisa) {
                const cash = this.cashOption;
                if (!cash) {
                    return;
                }
                const others = this.payments.filter((payment) => payment.option !== cash.key);
                this.payments = [...others, { option: cash.key, amount: PosMath.rupees(paisa), reference: '' }];
            },

            get tenderSuggestions() {
                const due = this.calc.net - this.calc.paid + this.calc.cash - this.calc.credit;
                if (due <= 0n) {
                    return [];
                }
                const notes = [10000n, 50000n, 100000n, 500000n];
                const rounded = notes.map((note) => ((due + note - 1n) / note) * note).filter((value) => value > due);
                return [...new Set([due, ...rounded].map(String))].slice(0, 4).map((value) => BigInt(value));
            },

            onAccount() {
                if (this.customer.is_walk_in) {
                    toast('Choose the customer first: the Walk-in Customer has no account.', 'warning');
                    this.openCustomer();
                    return;
                }
                const current = PosMath.units(this.credit, 2) ?? 0n;
                this.credit = PosMath.rupees(current + this.calc.remaining);
            },

            removePayment(index) {
                this.payments.splice(index, 1);
            },

            focusPayment() {
                if (this.isEmpty) {
                    return;
                }
                if (!this.payments.length && this.calc.net > 0n && this.cashOption) {
                    this.payments.push({ option: this.cashOption.key, amount: PosMath.rupees(this.calc.net), reference: '' });
                }
                this.$nextTick(() => root.querySelector('[data-payment-amount]')?.select());
            },

            creditWarning() {
                if (this.customer.is_walk_in || this.calc.credit === 0n || this.customer.credit_limit === null) {
                    return '';
                }
                const after = (PosMath.units(this.customer.balance, 2) ?? 0n) + this.calc.credit;
                const limit = PosMath.units(this.customer.credit_limit, 2) ?? 0n;
                if (after <= limit) {
                    return '';
                }
                return `Takes ${this.customer.name} to ${PosMath.money(after)}, over their limit of ${PosMath.money(limit)}.` + (this.config.blockCredit ? ' The shop doesn’t allow that.' : '');
            },

            // ── Checkout ─────────────────────────────────────────────────

            payload() {
                const normal = (value) => String(value ?? '').replace(/,/g, '').trim();
                return {
                    uuid: this.uuid,
                    customer_id: this.customer.is_walk_in ? null : this.customer.id,
                    lines: this.lines.filter((line) => line.included).map((line) => ({
                        unit_id: Number(line.unit_id),
                        quantity: normal(line.quantity),
                        unit_price: normal(line.price),
                        list_price: this.listPrice(line),
                        discount: PosMath.rupees(this.rowDiscount(line)),
                        class_set_id: line.class_set_id,
                    })),
                    discount: PosMath.rupees(this.calc.discount),
                    tax_rate: this.taxRate === '' ? null : normal(this.taxRate),
                    return_sale_id: this.returnSale?.id ?? null,
                    returns: this.returns.map((line) => (line.sale_item_id
                        ? { sale_item_id: line.sale_item_id, quantity: normal(line.quantity) }
                        : { unit_id: Number(line.unit_id), quantity: normal(line.quantity), unit_price: normal(line.unit_price) })),
                    payments: this.payments.filter((payment) => (PosMath.units(payment.amount, 2) ?? 0n) > 0n)
                        .map((payment) => ({ option: payment.option, amount: normal(payment.amount), reference: payment.reference })),
                    credit: PosMath.rupees(this.calc.credit),
                    expected_total: PosMath.rupees(this.calc.net),
                    note: this.note,
                };
            },

            async complete() {
                if (this.busy || this.result) {
                    return;
                }
                this.error = '';
                if (this.isEmpty) {
                    this.error = 'Scan or search an item to start a sale.';
                    return;
                }
                if (this.returnValue.pending) {
                    setTimeout(() => this.complete(), 400);
                    return;
                }
                if (this.returnValue.error) {
                    this.error = this.returnValue.error;
                    return;
                }
                this.recalc();
                if (this.calc.error) {
                    this.error = this.calc.error;
                    return;
                }
                // Nothing entered: the whole amount in cash (or paid back in cash).
                if (!this.payments.length && this.calc.credit === 0n && this.calc.net !== 0n && this.cashOption) {
                    const amount = this.calc.net < 0n ? -this.calc.net : this.calc.net;
                    this.payments.push({ option: this.cashOption.key, amount: PosMath.rupees(amount), reference: '' });
                    this.recalc();
                }
                if (this.calc.remaining > 0n) {
                    this.error = `${PosMath.money(this.calc.remaining)} is still ${this.isRefund ? 'to pay back' : 'to pay'}.`;
                    return;
                }
                if (this.calc.over) {
                    this.error = this.isRefund ? 'The refund is more than is due back.' : 'Only cash can be more than the bill (the rest is change).';
                    return;
                }

                this.busy = true;
                let response;
                try {
                    response = await live().checkout(this.payload(), this.approvals);
                } catch (e) {
                    response = { ok: false, error: 'The sale couldn’t be sent. Check the connection and press Complete again; it won’t be charged twice.' };
                }
                this.busy = false;

                if (response.ok) {
                    this.finished(response);
                    return;
                }
                if (response.approval) {
                    this.approval = response.approval;
                    this.pin = '';
                    this.pinError = '';
                    this.modal = 'pin';
                    this.$nextTick(() => this.$refs.pin?.focus());
                    return;
                }
                if (response.prices) {
                    this.lines.forEach((line) => {
                        const price = response.prices[line.unit_id];
                        if (price !== undefined) {
                            this.unitOf(line).prices[this.customer.level] = price;
                            if (!line.custom) {
                                line.price = price;
                            }
                        }
                    });
                }
                this.error = response.error || 'The sale couldn’t be completed.';
                if (response.reload) {
                    setTimeout(() => window.location.reload(), 2500);
                }
            },

            async submitPin() {
                if (!this.pin) {
                    return;
                }
                const response = await live().approve(this.pin, this.approval.permissions, this.approval.percent);
                this.pin = '';
                if (!response.ok) {
                    this.pinError = response.error;
                    this.$nextTick(() => this.$refs.pin?.focus());
                    return;
                }
                this.approvals.push(response.token);
                this.modal = null;
                toast(`Approved by ${response.name}.`);
                this.complete();
            },

            finished(response) {
                this.result = response;
                this.customer = response.customer.is_walk_in ? response.customer : this.config.walkIn;
                this.clearCart();
                const print = this.config.print;
                const url = response.sale ? (print.after_sale === 'invoice' ? response.sale.invoice_url : response.sale.receipt_url) : response.return?.receipt_url;
                if (print.auto_print && print.after_sale !== 'none' && url) {
                    this.printUrl(url);
                }
                // Keep the search box focused: scanning the next item starts the next sale.
                this.focusSearch();
            },

            printResult(alternate = false) {
                const sale = this.result?.sale;
                const invoiceFirst = this.config.print.after_sale === 'invoice';
                const url = sale ? ((invoiceFirst !== alternate) ? sale.invoice_url : sale.receipt_url) : this.result?.return?.receipt_url;
                if (url) {
                    this.printUrl(url);
                }
            },

            printUrl(url) {
                let frame = document.getElementById('pos-print-frame');
                if (!frame) {
                    frame = document.createElement('iframe');
                    frame.id = 'pos-print-frame';
                    frame.title = 'Printing';
                    frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
                    document.body.appendChild(frame);
                }
                frame.src = url + (url.includes('?') ? '&' : '?') + 'autoprint=1&embed=1&t=' + Date.now();
            },

            clearCart() {
                this.uuid = uuid();
                this.lines = [];
                this.returns = [];
                this.returnSale = null;
                this.returnMode = false;
                this.returnValue = { total: 0n, amounts: [], pending: false, error: '' };
                this.discountInput = '';
                this.taxRate = '';
                this.showTax = false;
                this.payments = [];
                this.credit = '';
                this.note = '';
                this.showNote = false;
                this.approvals = [];
                this.error = '';
            },

            newSale() {
                this.result = null;
                this.customer = this.config.walkIn;
                this.clearCart();
                this.focusSearch();
            },

            clearAll() {
                if (!this.isEmpty && !window.confirm('Clear this cart?')) {
                    return;
                }
                this.newSale();
            },

            // ── Hold and resume ──────────────────────────────────────────

            openHold() {
                if (!this.lines.length) {
                    this.error = 'There’s nothing to hold.';
                    return;
                }
                if (this.returns.length) {
                    this.error = 'Finish the return before holding the cart.';
                    return;
                }
                this.holdLabel = this.customer.is_walk_in ? '' : this.customer.name;
                this.modal = 'hold';
                this.$nextTick(() => this.$refs.holdLabel?.focus());
            },

            async confirmHold() {
                const response = await live().hold({ lines: this.lines, customer: this.customer, discount: this.discountInput, taxRate: this.taxRate, note: this.note }, this.holdLabel, PosMath.rupees(this.calc.total));
                if (!response.ok) {
                    this.error = response.error;
                    return;
                }
                this.held = response.count;
                this.modal = null;
                toast('Cart put on hold.');
                this.newSale();
            },

            async openHeld() {
                this.modal = 'held';
                this.heldList = await live().heldSales();
            },

            async resume(id) {
                if (!this.isEmpty && !window.confirm('Replace the current cart with the held one?')) {
                    return;
                }
                const response = await live().resume(id);
                if (!response.ok) {
                    toast(response.error, 'warning');
                    this.heldList = await live().heldSales();
                    return;
                }
                this.newSale();
                const cart = response.cart;
                this.customer = cart.customer || this.config.walkIn;
                this.lines = (cart.lines || []).map((line) => ({ ...line, key: key() }));
                this.discountInput = cart.discount || '';
                this.taxRate = cart.taxRate || '';
                this.showTax = this.taxRate !== '';
                this.note = cart.note || '';
                this.held = response.count;
                this.modal = null;
            },

            async discardHeld(id) {
                if (!window.confirm('Discard this held cart?')) {
                    return;
                }
                const response = await live().discardHeld(id);
                this.heldList = response.held;
                this.held = response.held.length;
            },

            // ── Keyboard ─────────────────────────────────────────────────

            hotkey(event) {
                if (event.key === 'Escape' && this.modal) {
                    this.modal = null;
                    this.focusSearch();
                    return;
                }
                if (this.modal) {
                    return;
                }
                if (this.result && event.key === 'Enter' && !event.target.matches('a, button')) {
                    event.preventDefault();
                    this.newSale();
                    return;
                }
                if (this.result && event.key === 'F9') {
                    event.preventDefault();
                    this.printResult();
                    return;
                }
                const actions = {
                    F2: () => this.focusSearch(),
                    F4: () => this.openCustomer(),
                    F7: () => root.querySelectorAll('[data-qty]')[this.lines.length - 1]?.select(),
                    F8: () => this.openHold(),
                    F9: () => this.focusPayment(),
                };
                if (actions[event.key]) {
                    event.preventDefault();
                    actions[event.key]();
                } else if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                    event.preventDefault();
                    this.complete();
                }
            },
            };
        });
    });
})();
