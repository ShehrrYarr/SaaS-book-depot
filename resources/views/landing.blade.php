{{--
    The public landing page (LandingController). Standalone: its own styles
    in public/landing/landing.css, no Herozi or Livewire.

    $try: role key => demo sign-in link (null when there's no demo site)
    $whatsapp: a wa.me link to BookDepot with a first message typed
--}}
@php
    $name = config('app.name');
    $digits = (string) config('bookdepot.contact.whatsapp');
    $phone = strlen($digits) === 12 && str_starts_with($digits, '92')
        ? '+92 '.substr($digits, 2, 3).' '.substr($digits, 5)
        : '+'.$digits;
    $hasDemo = $try->filter()->isNotEmpty();
    $css = 'landing/landing.css';

    $roles = [
        'shop-admin' => [
            'who' => 'The owner or manager',
            'does' => 'Sees everything: profit and every report, cost prices, cash and bank balances, staff and what each person may do, and the shop’s settings.',
            'not' => 'Also sees the activity log: who voided a sale, gave a discount or changed a price, and when.',
            'person' => 'Bilal Ahmed, the owner of Al-Noor Book Depot',
        ],
        'cashier' => [
            'who' => 'Serves at the counter',
            'does' => 'Sells, takes payments from customers and schools, sells on credit, and handles returns and exchanges. Can give discounts up to 10%; more needs the owner’s PIN.',
            'not' => 'Doesn’t see cost prices, profit, other cashiers’ sales or the bank accounts.',
            'person' => 'Sana Iqbal, a cashier',
        ],
        'inventory-manager' => [
            'who' => 'Looks after the stock room',
            'does' => 'Adds products, prices and class sets, brings in lists from Excel, records supplier bills and stock write-offs, and checks what’s running low.',
            'not' => 'Doesn’t sell at the till or see the cash and bank accounts.',
            'person' => 'Usman Tariq, who runs the stock room',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>document.documentElement.classList.add('js');</script>
    <title>{{ $name }}: software for book depots and school suppliers</title>
    <meta name="description" content="{{ $name }} runs the till, the stock room and school accounts for book depots and school suppliers in Pakistan. Try the demo as an owner, a cashier or a stock manager.">
    <meta property="og:title" content="{{ $name }}: software for book depots and school suppliers">
    <meta property="og:description" content="The till, the stock room and what every school owes you, on one screen.">
    <meta name="theme-color" content="#1C2E57">
    <link rel="icon" type="image/png" href="{{ asset('assets/images/Favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Literata:opsz,wght@7..72,400..700&display=swap">
    <link rel="stylesheet" href="{{ asset($css) }}?v={{ @filemtime(public_path($css)) }}">
</head>

<body>
    <a class="skip" href="#main">Skip to the content</a>

    <header class="site-header">
        <div class="wrap">
            <a href="{{ route('home') }}" class="wordmark">{{ $name }}</a>
            <div class="header-end">
                <nav class="site-nav" aria-label="On this page">
                    <a href="#day">What it does</a>
                    <a href="#roles">Who uses it</a>
                    <a href="#pricing">Pricing</a>
                </nav>
                <a href="{{ route('find-shop') }}" class="btn btn-line btn-small">Sign in</a>
            </div>
        </div>
    </header>

    <main id="main">
        <section class="hero">
            <div class="wrap">
                <div class="hero-text">
                    <h1>Your whole book depot, on one screen.</h1>
                    <p class="lead">
                        The till, the stock room and what every school owes you. {{ $name }} is made for book depots
                        and school suppliers in Pakistan, and it runs in the web browser on the computers you already have.
                    </p>
                    <div class="actions">
                        @if ($hasDemo)
                            <a href="#roles" class="btn btn-ink">Try the demo</a>
                        @endif
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn {{ $hasDemo ? 'btn-line' : 'btn-ink' }}">
                            @include('landing.whatsapp-icon')
                            Message us on WhatsApp
                        </a>
                    </div>
                    <p class="hero-note">April’s rush, a school’s whole book list and a counter full of parents: this is what it was built for.</p>
                </div>

                <div class="printer">
                    <div class="printer-slot" aria-hidden="true"></div>
                    <div class="receipt-feed">
                        <div class="receipt-shadow">
                            <div class="receipt" role="img" aria-label="A receipt for a Class 5 book set sold to Green Valley School at school prices: four textbooks, registers, pens, a geometry box and book covering, total Rs 4,503 paid in cash.">
                                <div class="r-head">
                                    <strong>AL-NOOR BOOK DEPOT</strong>
                                    <span>Shop 12, Urdu Bazaar, Lahore</span>
                                    <span>0300 1112233</span>
                                </div>
                                <div class="r-rule"></div>
                                <div class="r-meta"><span>Sale 1042</span><span>14 Apr, 10:32 am</span></div>
                                <div class="r-meta"><span>Green Valley School</span><span>Class 5 set</span></div>
                                <div class="r-rule"></div>
                                <div class="r-lines">
                                    <span>Crescent English Reader 5</span><span>1</span><span>855</span>
                                    <span>Lyceum Mathematics 5</span><span>1</span><span>1,035</span>
                                    <span>Indus Urdu Kitab 5</span><span>1</span><span>432</span>
                                    <span>Bright Science 5</span><span>1</span><span>801</span>
                                    <span>Register 200 pages (A4)</span><span>4</span><span>720</span>
                                    <span>Roshan ball pen, blue</span><span>2</span><span>60</span>
                                    <span>Geometry box (standard)</span><span>1</span><span>450</span>
                                    <span>Book covering</span><span>5</span><span>150</span>
                                </div>
                                <div class="r-rule"></div>
                                <div class="r-sum"><span>Items</span><span>16</span></div>
                                <div class="r-sum r-total"><span>Total</span><span>Rs 4,503</span></div>
                                <div class="r-sum"><span>Cash</span><span>5,000</span></div>
                                <div class="r-sum"><span>Change</span><span>497</span></div>
                                <div class="r-rule"></div>
                                <div class="r-foot">
                                    <span>Covered books can’t be returned.</span>
                                    <span>Powered by {{ $name }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section till" aria-labelledby="till-title">
            <div class="wrap">
                <h2 id="till-title">The till your cashiers will use</h2>
                <p class="section-intro">
                    Tap a picture, scan a barcode or type a few letters of a title. A school’s whole class set goes in with one tap,
                    at that school’s own prices, with extras like a geometry box left for the parent to choose.
                    Take cash, a card, a bank transfer, or put it on the school’s account.
                </p>
                <figure class="shot">
                    <img src="{{ asset('landing/till.webp') }}" width="1440" height="900" loading="lazy"
                         alt="The {{ $name }} till: item pictures with category chips, Green Valley School’s Class 5 set first; the set in the cart at school prices, the geometry box left unticked, and a total of Rs. 3,903.">
                </figure>
            </div>
        </section>

        <section class="section day" id="day" aria-labelledby="day-title">
            <div class="wrap">
                <div class="day-head">
                    <h2 id="day-title">A day at the depot</h2>
                    <p class="section-intro">From opening the drawer to counting it at night, every part of the day is in one place.</p>
                </div>
                <ol class="steps">
                    <li>
                        <div>
                            <h3>Open the till</h3>
                            <p>Each cashier starts a shift with the cash in the drawer, and everything they take is counted against it.</p>
                        </div>
                    </li>
                    <li>
                        <div>
                            <h3>Serve the counter</h3>
                            <p>Find books by title, ISBN, class or barcode. Sizes, colours and packs like a dozen registers are one tap. Print a receipt or an A4 invoice, or send it to the customer on WhatsApp.</p>
                        </div>
                    </li>
                    <li>
                        <div>
                            <h3>Look after your schools</h3>
                            <p>Every school has its own prices and credit limit. Give a quotation, deliver a big order in parts, and send a statement of every bill and payment.</p>
                        </div>
                    </li>
                    <li>
                        <div>
                            <h3>Keep the shelves full</h3>
                            <p>Record supplier bills, pay suppliers from cash or the bank, and see what’s running low before the rush. Print barcode labels, or bring your whole list in from Excel.</p>
                        </div>
                    </li>
                    <li>
                        <div>
                            <h3>Close the day</h3>
                            <p>Count the cash and the shift shows whether it’s short or over. Then see the day’s sales, profit and best sellers, and what customers and schools still owe.</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <section class="section roles" id="roles" aria-labelledby="roles-title">
            <div class="wrap">
                <h2 id="roles-title">Who uses it</h2>
                <p class="section-intro">
                    Everyone signs in with their own account and sees only their part of the shop.
                    @if ($hasDemo)
                        Try each one in the demo shop, Al-Noor Book Depot.
                    @endif
                </p>

                <div class="roles-list">
                    @foreach ($roles as $key => $role)
                        <article class="role">
                            <div>
                                <h3>{{ \App\Support\Demo::ROLES[$key] }}</h3>
                                <p class="who">{{ $role['who'] }}</p>
                            </div>
                            <div>
                                <p>{{ $role['does'] }}</p>
                                <p class="not">{{ $role['not'] }}</p>
                            </div>
                            @if ($try[$key])
                                <div class="role-try">
                                    <a href="{{ $try[$key] }}" class="btn btn-ink">Try as {{ \App\Support\Demo::ROLES[$key] }}</a>
                                    <span>You’ll be {{ $role['person'] }}.</span>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <p class="roles-note">
                    Need a senior cashier who can give 15%, or a helper who only takes payments? The owner can make new roles and tick what each one may do.
                    @if ($hasDemo)
                        The demo shop is made up, with three months of sales in it. Try anything: it’s all put back every night.
                    @else
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener">Ask us for a demo on WhatsApp.</a>
                    @endif
                </p>
            </div>
        </section>

        <section class="section facts-section" aria-labelledby="facts-title">
            <div class="wrap">
                <h2 id="facts-title">Good to know</h2>
                <div class="facts">
                    <div>
                        <h3>Urdu where you need it</h3>
                        <p>Write product names in Urdu, and put Urdu in your receipt’s header and footer.</p>
                    </div>
                    <div>
                        <h3>Nothing to install</h3>
                        <p>Open it in Chrome or Edge on the shop’s computer. Receipts print on your 80 mm printer.</p>
                    </div>
                    <div>
                        <h3>Your shop’s own sign-in</h3>
                        <p>Staff sign in on your shop’s page with your name and logo, and your records are kept apart from every other shop’s.</p>
                    </div>
                    <div>
                        <h3>Backed up every night</h3>
                        <p>A copy of your records is made every night, so a broken computer doesn’t mean lost accounts.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="pricing" id="pricing" aria-labelledby="pricing-title">
            <div class="wrap">
                <div>
                    <h2 id="pricing-title">Pricing</h2>
                    <p>Plans depend on your shop: how many people sign in and how busy your counter gets. Send us a message and we’ll tell you what yours would cost.</p>
                </div>
                <div class="pricing-end">
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-paper">
                        @include('landing.whatsapp-icon')
                        Message us on WhatsApp
                    </a>
                    <p class="call">Or call <a href="tel:+{{ $digits }}">{{ $phone }}</a></p>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="wrap">
            <p><strong>{{ $name }}</strong>, software for book depots and school suppliers in Pakistan.</p>
            <p><a href="{{ route('find-shop') }}">Staff sign in</a></p>
        </div>
    </footer>

    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="wa-float" aria-label="Message us on WhatsApp">
        @include('landing.whatsapp-icon')
        <span class="wa-label" aria-hidden="true">Message us on WhatsApp</span>
    </a>

    <script>
        // The receipt prints when it comes into view (straight away on wide screens).
        (() => {
            const printer = document.querySelector('.printer');
            if (!('IntersectionObserver' in window)) {
                printer.classList.add('is-printing');
                return;
            }
            new IntersectionObserver((entries, observer) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    printer.classList.add('is-printing');
                    observer.disconnect();
                }
            }, { threshold: 0.2 }).observe(printer);
        })();

        // A button that opens another page (Sign in, Try as…) shows it was pressed.
        (() => {
            const reset = (button) => {
                button.innerHTML = button.dataset.label;
                button.style.minWidth = '';
                button.classList.remove('is-busy');
            };
            document.addEventListener('click', (event) => {
                const button = event.target.closest('a.btn[href]');
                if (!button || button.classList.contains('is-busy') || button.target === '_blank' || button.getAttribute('href').startsWith('#')
                    || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }
                button.dataset.label = button.innerHTML;
                button.style.minWidth = button.getBoundingClientRect().width + 'px';
                button.innerHTML = '<span class="busy-ring" aria-hidden="true"></span><span role="status">Please wait…</span>';
                button.classList.add('is-busy');
                setTimeout(() => button.isConnected && button.classList.contains('is-busy') && reset(button), 20000);
            });
            // Coming Back to this page from the browser's memory.
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    document.querySelectorAll('.btn.is-busy').forEach(reset);
                }
            });
        })();
    </script>
</body>

</html>
