# BookDepot SaaS — Project Brief

A multi-tenant SaaS for Pakistani book depots and school suppliers. It covers a per-shop POS, inventory, school orders, ledgers and reports. It's built on Laravel 12 and the Herozi template, and pages switch without full reloads (Livewire `wire:navigate`).

- **Agreed:** 2026-11-26, from the original build specification plus a 7-round Q&A.
- **Status:** Phase 6 (hardening & handover) finished 2026-11-28: all six planned phases are built. Phase 7 (the landing page and demo site, decisions 85–91) was added and finished the same day, and Phase 8 (product pictures and the picture till, decisions 92–98) after it. Next: your review, then the items in §6 (Still open) before going live. Setup is in the [README](../README.md); going live is in [DEPLOYMENT.md](DEPLOYMENT.md).
- **Precedence:** this file is the source of truth. Where it differs from the original spec, this file wins.

---

## 1. Starting point (inspected 2026-11-26)

| Item | Finding |
|---|---|
| Framework | Laravel 12 skeleton (`laravel/framework ^12.0`), PHP 8.2.26 from WAMP (`C:\wamp64`) |
| Tooling | Composer 2.8.9 · Node 24.5 · npm 11.5 · Yarn 1.22 · git 2.49 |
| Database | MySQL running on port 3306 (WAMP), `pdo_mysql` enabled; `.env` still points at SQLite |
| Packages | No Livewire and no auth package; only the default users/cache/jobs migrations |
| Dependencies | `vendor/` and `node_modules/` not installed yet |
| Herozi | 188 Blade view files (demo pages and partials). Laravel Mix builds the assets from `resources/assets` into `public/assets` (already built) |
| Herozi libraries | ApexCharts, Chart.js, ECharts, Choices.js, Air Datepicker, Grid.js, List.js, SweetAlert2, SimpleBar, Tagify, Cleave, Dropzone, Swiper, Quill, FullCalendar, SortableJS and more |
| Version control | Not a git repository yet |
| Location | Inside OneDrive. Kept there by choice; pause sync during large installs and builds |

### Problems found at the start, all fixed in Phase 0
1. `routes/web.php` had a catch-all `Route::get('{page}')` serving the demo pages, which would have captured app routes such as `/login`. The demo pages now live in `resources/views/herozi/` behind the local-only route `/_dev/herozi/{page}`.
2. Views extended `partials.layouts.master`, but the folder was named `partials/Layouts`. That works on Windows and fails on Linux servers. Renamed to lowercase.
3. Herozi's JavaScript starts on `DOMContentLoaded` and inside IIFEs, so it doesn't survive `wire:navigate`. Replaced by `resources/assets/js/bookdepot/spa.js` plus Alpine components (see §4).
4. Stray `">` after `asset()` attributes in Herozi partials: removed. (`<main>`/`<div>` turned out to be closed in `bottom-wrapper`.)

---

## 2. Decisions

### Platform
| Topic | Decision | What it means for the build |
|---|---|---|
| Hosting | Cloud VPS | Cron and queue workers are available; Nginx, PHP-FPM, MySQL; free SSL |
| Internet | Online-only now, offline later | The cart lives in the browser (Alpine). Checkout goes through one server-side service that takes the whole cart plus an ID created in the browser, so a retried submission can't create a duplicate sale. An offline queue can be added later without a rewrite |
| Database | MySQL (WAMP locally) | `utf8mb4` everywhere for Urdu text; row locks on stock and balance updates |
| Country | Pakistan, PKR | `Rs.` formatting, `Asia/Karachi` timezone, NTN/STRN fields, `+92` phone format |

### Tenancy & SaaS
| Topic | Decision | Notes |
|---|---|---|
| Shop URLs | Path-based: `/shop/{slug}/…` | Super Admin portal at `/admin`. A browser is logged into one shop at a time |
| Locations | One location per shop, ready for branches | Each shop gets a hidden default "Main" location. Stock levels and movements carry `location_id`, so branches can be turned on later |
| Logins | Each user belongs to exactly one shop | `users.shop_id`. Emails are unique per shop, so the same email can exist in two shops |
| Subscription | Plan name and expiry date, set manually | A warning banner appears 7 days before expiry. After expiry or suspension, the shop's login page says to contact support. Super Admin can extend or reactivate |

### Access & cash control
| Topic | Decision | Notes |
|---|---|---|
| Roles | Custom roles with a permission matrix per shop | Every new shop starts with editable Shop Admin, Cashier and Inventory Manager roles. Shop Admin is protected: it can't be deleted or have permissions removed |
| Cashier defaults | Can override prices, give discounts, process returns/refunds and sell on credit | A shop can untick any of these in the matrix |
| Super Admin support | Can impersonate a shop admin, with an audit log | A banner shows while impersonating. "Leave" returns to the admin portal. Start and end are logged |
| Cash at the till | Cashier shifts with a cash count | Open a shift with an opening float, sell, then close it by counting the cash. The system shows expected vs counted (over/short). Cash still posts to Cash in Hand |

### Catalog & inventory
| Topic | Decision | Notes |
|---|---|---|
| Units & packs | Unit conversion | Stock is kept in a base unit (piece or sheet). Sellable units such as Box (12), Dozen (12) and Ream (500) each have their own price and barcode |
| Class sets | Per school, class and academic session | Selling a set adds its items to the cart. The cashier can untick items the student already has. Stock is deducted item by item |
| Sessions | Sets belong to an academic session (e.g. 2026–27) | Clone a session's sets into next year, then edit them. Old sets stay as history |
| Barcodes | Scanners at the POS, printable labels, auto-generated SKUs and barcodes | ISBN is stored and searchable but isn't required to be the barcode |
| Pricing | Price levels: Retail, Wholesale, School | Each customer or school is assigned a level, and the POS applies it automatically. If a level price is blank, Retail is used |
| Import | Excel/CSV import | Products, variants, units, prices and opening stock, with a downloadable template and a row-by-row error report |

### Sales, money & documents
| Topic | Decision | Notes |
|---|---|---|
| Tax | Optional GST %, no FBR integration | Off by default. Set per product or per invoice. NTN/STRN print if entered |
| Payment accounts | Cash in Hand (created by default, can't be deleted) plus bank accounts the shop adds | Card payments post to the bank account the card machine pays into. No mobile wallets or cheques for now |
| Split payments | Yes, at the POS | Any mix of active accounts. The remainder can go on credit if the role allows it |
| School documents | Quotations, and sales orders that can be delivered in parts | No delivery challans |
| Returns | Customer returns and exchanges, returns to suppliers, damage/loss write-offs | No stock-take module for now |

### Printing, sharing & language
| Topic | Decision | Notes |
|---|---|---|
| Receipts | 80mm thermal printed from the browser (58mm available as a setting) | Plus an A4 invoice. The print stylesheet hides Herozi's sidebar and topbar. Chrome's kiosk printing mode can skip the print dialog |
| Header/footer | Per-shop Print & Invoice Settings with live preview | As described in spec §5 |
| Sharing | WhatsApp share | A `wa.me` link with a message and a signed public link to the invoice. No PDF download, email or SMS for now |
| Language | English interface; Urdu text supported | Urdu can be used in product names and in the print header and footer. Prints use a bundled Urdu font (Noto Nastaliq Urdu) |

### Reports (on top of spec §6)
- Profit by item and category (weighted-average cost)
- Receivable and payable aging (0–30, 31–60, 61–90, 90+ days)
- Stock valuation (at cost and at retail)
- The spec's reports stay in scope: sales history, item-wise movement, low stock, payment-method breakdown, and account and party ledgers. The shift-close screen shows each shift's summary. There's no separate cashier-performance report.

### Workflow
- Build in phases. You test each phase before the next one starts.
- Local git repository, with a commit at each milestone. Nothing is pushed anywhere.

---

## 3. Defaults assumed unless you say otherwise
These weren't asked in the Q&A. Each is an ordinary choice that's easy to change now and harder to change later.

1. **Completed sales are never edited.** Users with permission can void a sale (a reason is required), which reverses its stock and payments. Other corrections go through returns.
2. **Audit log** covers voids, price overrides, discounts, returns, stock adjustments, role changes and impersonation.
3. **Admin PIN override:** if a role lacks a POS permission, an admin can approve that single action by entering their PIN at the till. The approval is logged.
4. **Roles can carry a maximum discount %** alongside their permission ticks.
5. **Negative stock is blocked** by default. A shop setting can allow it.
6. **Credit limits** per customer or school show a warning when exceeded. A shop setting can block the sale instead.
7. **Weighted-average costing** is used for profit and stock valuation.
8. **Purchases** are recorded as direct purchase bills (no purchase orders), along with supplier payments and purchase returns.
9. **Opening balances** can be entered during onboarding for stock, customers and schools, suppliers, and bank accounts.
10. **Expenses module:** expense categories, with each expense paid from Cash in Hand or a bank account.
11. **Account transfers:** depositing cash into a bank, withdrawing from a bank to cash, and bank-to-bank.
12. **Simple ledgers, not full double-entry accounting.** Every money movement is recorded as an account transaction. Customer, school and supplier balances come from their ledgers.
13. **Sales orders:** each delivery deducts stock and creates an invoice for what was delivered. Advance payments against an order are allowed.
14. **Returns** are normally linked to the original invoice. The refund goes to cash or bank, or is credited to the customer's account. An exchange is a return plus a new sale in one transaction.
15. **The POS needs an open shift**, and a cashier can have only one open shift at a time.
16. **Document numbers** run per shop, with configurable prefixes (e.g. `INV-`, `QT-`, `SO-`, `PB-`) and a continuous sequence.
17. **Tax is added on top** (exclusive) by default. Each shop can switch to tax-inclusive prices.
18. **Barcode labels** print on A4 sticker sheets (configurable grid) or as single thermal labels.
19. **"Find your shop" page** at `/`: typing a shop code or slug opens that shop's login page, and the device remembers the last shop used. Shops aren't listed publicly.
20. **Creating a shop** (done by the Super Admin) automatically sets up the Main location, Cash in Hand, the default roles, print settings, a Walk-in Customer, and optionally a starter book-depot category tree.
21. **Tables** are Livewire tables with server-side search, filters, sorting and pagination, styled with Herozi's table classes. They replace Grid.js, which conflicts with Livewire's page updates. Charts use Herozi's ApexCharts.
22. **The POS screen** is full width with the sidebar collapsed. It has keyboard shortcuts for search, quantity, hold and pay, and large touch targets.
23. **Theme:** Herozi's vertical layout. The theme customizer panel is hidden from shop users, and the light/dark toggle stays.
24. **Herozi demo pages** stay reachable on a local-only route during the build and are removed before production.

Chosen while building Phase 2:

25. **Item structure:** an item (product) has one or more variants (sizes, colours, rulings: up to three options). Stock and SKUs belong to variants. Each variant is sold in its base unit and optionally in packs, each with its own barcode and Retail/Wholesale/School prices.
26. **Packs are set per item:** a pack (e.g. Dozen = 12) and its prices apply to every variant of the item; each variant's pack gets its own barcode.
27. **Generated codes:** SKUs are the category's code plus a shop-wide number (`NBK-00012`). Generated barcodes are EAN-13 in GS1's in-store range (starting with 2), numbered per shop, so they never clash with publishers' ISBN barcodes.
28. **Low-stock alerts:** each variant can have its own alert level; otherwise the shop default (5, changeable in Shop settings) applies, and 0 turns the default off.
29. **Average cost** is shop-wide rather than per location, and an item with no stock takes its usual cost price as its average.
30. **Schools are customers** (type "school") in one customers table, so Phase 3's ledgers, payments and price levels treat them alike. Class sets can also be for "any school".
31. **Class sets** list items in base units and have no fixed price: the set's price is the sum of its items' current prices at the customer's price level. Items can be marked optional (they start unticked at the till).
32. **Import:** up to 2,000 rows per file. Rows whose SKU already exists update that item's prices, cost and alert level only. Missing categories are created; units and classes must already exist. An item with any bad row is skipped as a whole and reported.
33. **Deleting vs archiving:** items and variants with stock history or in a class set can only be archived (a pack can always be removed; the history keeps its name). Stock adjustments can't be edited; a correction is another adjustment.

Chosen while building Phase 3:

34. **Balances:** a customer's or school's balance is what they owe the shop; a supplier's is what the shop owes them. Negative means paid in advance. Payments go against the balance, not against particular bills; Phase 5's aging report works out what's overdue from the ledger (oldest first).
35. **Opening balances** for customers, schools, suppliers and accounts are entered on their forms. Changing one later adds a correction row rather than rewriting history.
36. **Payments:** money in is numbered `RCT-`, money out `PAY-`. The usual direction (a customer paying, the shop paying a supplier) can carry a settlement discount; the other way is a refund. Refunding a customer's advance needs *Accounts* permission as well as *Receive payments*.
37. **Card machines:** a bank account can name the card machine that pays into it. "Card" is then offered for money coming in (never for paying suppliers), and the money lands in that account.
38. **Void instead of edit:** payments, transfers, expenses, purchase bills and returns can't be edited. Voiding one (a reason is required) posts reversing rows dated today and keeps the document, marked void. Voiding a customer payment needs *Accounts* permission; supplier documents need *Suppliers*. A bill can't be voided while it has returns, or once its stock has been sold (return what's left instead). Voiding a bill or return also voids the payments made with it unless unticked.
39. **Purchase bills:** each line is bought in a unit (piece, dozen, carton…) at a cost with an optional trade discount %. The bill discount and freight/other charges are spread over the lines by value into each line's landed cost, which feeds the average cost. Saving a bill updates the items' cost prices to the landed cost unless unticked. Only stock-tracked items go on bills; other spending is an expense.
40. **Returns to suppliers** are either against one bill (each line limited to what's left of it) or free-standing, for season-end returns of books from many bills (costed at the last price paid to that supplier). Stock leaves at the return cost and the average cost of what remains is adjusted. A refund received at once is recorded as a payment from the supplier; otherwise the return comes off what the shop owes.
41. **Accounts may go below zero** (for example while purchases are entered before cash sales). The accounts page flags it instead of blocking.
42. **Credit limits:** a shop setting chooses whether going over a limit only warns (default) or blocks the sale. The till enforces it in Phase 4.
43. **The Walk-in Customer** exists in every shop for cash sales but is hidden from customer lists and can't be edited.
44. **Dates** on money documents are dd/mm/yyyy, may be backdated but never in the future. Ledgers sort by date, then by entry order, and show running balances worked out from the whole ledger.
45. **Customers and schools share one list**; the Schools menu item opens it filtered. New schools start on School prices.

Chosen while building Phase 4:

46. **What a sale puts on the customer's account:** only the part left unpaid. Money taken at the till goes straight into its accounts as part of the sale (no separate RCT- receipt). A named customer's invoices are listed on Sales, filtered by customer.
47. **Paying at the till:** any mix of cash, bank transfer and card (per active account). Cash beyond the bill is change; Complete with nothing entered takes the whole amount in cash; "On account" has to be chosen. Credit needs *Sell on credit* unless the customer's advance already covers it, and the Walk-in Customer can never buy on credit.
48. **GST:** a rate per product, or one rate for the whole sale, quotation or order. Added on top by default; Shop settings can switch to prices that include GST. The bill discount is shared over the lines by value before tax. Every sale line keeps its revenue without tax (after all discounts) and its average cost when sold, for Phase 5's profit report.
49. **Discounts and price changes at the till:** per line (an amount or a %) and on the whole bill. All discounts together, as a % of the bill before discounts, are checked against the role's limit (Cashier 10%). Changing a price needs *Change item prices*. Both are recorded in the activity log.
50. **Admin PIN override:** staff whose role allows a till action set a 4–8 digit PIN on My account (PINs must differ within a shop). When a cart needs more than the cashier's role allows, the till asks for a PIN; the approval covers that one sale for 5 minutes and is logged. Wrong PINs are limited to 5 a minute.
51. **Shifts:** one open shift per cashier, opened with a float. The cash expected at the close is the float plus every Cash in Hand movement the cashier made during the shift (cash sales after change, payments received, refunds, cash expenses, voids). The count and any over/short are recorded with the shift, not posted to the account.
52. **Returns and exchanges** happen at the till. Against an invoice (scan the receipt's barcode or type its number), each line is limited to what's left of it and refunded at what was actually paid (after discounts, tax included); the last pieces of a line settle it to the paisa. Without a receipt, items are scanned and refunded at today's price. Refunds go out in cash or by bank transfer (never to a card), or come off the customer's account. An exchange is one transaction: the returned goods' value goes towards the new items and only the difference is paid or refunded. Returned items go back into stock at what they cost when sold.
53. **Voiding sales** needs *Void completed sales*. A sale with returns can't be voided (void the returns first). Voiding an exchange sale voids the return taken in with it; that return can't be voided on its own. A voided delivery goes back onto its order.
54. **Held carts** are shared by every till in the shop; resuming one removes it from the list. A cart with returns can't be held.
55. **The till's cart** is kept in the browser tab (it survives a refresh) and checked again at checkout: if a price changed since the item was added, the sale is refused and the cart shows the new price.
56. **Quotations (QT-)** are for a named customer or school, can be edited while open, and carry a valid-until date (shown as expired afterwards, but still usable). "Make it an order" copies the lines and prices.
57. **Sales orders (SO-)** keep the agreed price and discount % per line and can be edited until fully delivered, but no line can drop below what's been delivered. Each delivery is an invoice at the order's prices, optionally paid on delivery; the rest goes on the customer's account, where advances (payments that mention the order) already sit. Cancelling closes the rest. Orders don't reserve stock.
58. **Printing:** an 80 mm (or 58 mm) thermal receipt and an A4 invoice, printed from the browser. A setting chooses what the till prints after a sale and whether it prints straight away (with Chrome's kiosk printing there's no dialog). Receipts carry the invoice number as a barcode, for returns. Account customers' documents show their balance before and after. Print & invoice settings cover the header line, footers, logos, NTN/STRN and document prefixes (the count carries on when a prefix changes).
59. **WhatsApp sharing:** a wa.me link with a message and a signed link to the A4 invoice (it doesn't expire). Pakistani mobile numbers are converted to 92…; for a landline or the Walk-in Customer, WhatsApp asks whom to send it to.
60. **Urdu on prints:** printed in Noto Nastaliq Urdu when it's installed on the till computer, or once the font file is added at `public/assets/fonts/NotoNastaliqUrdu-Regular.ttf`; otherwise in the system's own Urdu font.

Chosen while building Phase 5:

61. **Who sees which report:** *Sales, payment-method, stock movement and reorder reports* (`reports.view`) opens the sales summary, sales by item (without cost), payment methods, stock movement and low stock & reorder. *Profit & loss, aging and stock valuation* (`reports.financial`) adds those three plus cost, profit and margin wherever they appear; it shows costs even without *See cost prices*. *View Cash in Hand…* (`accounts.view`) opens the cash & bank summary. The Reports menu appears with any of the three.
62. **Periods:** today, yesterday, this week (Monday first), last 7 days, this month (the default), last month, last 30 days, this year, this or last financial year (1 July–30 June), or chosen dates. Up to 62 days are shown day by day, longer ranges by month. "On the days before" comparisons use the same number of days just before.
63. **What counts, and when:** sales on their invoice date, customer returns on the day they came back; voided sales, returns and payments never count. The cash & bank summary follows the account ledgers exactly, so a voided document shows twice (as recorded, and reversed on the day of the void). Stock movement counts on the day it was recorded.
64. **Profit:** revenue is sales without GST after every discount, less returns. Cost of goods is each item's weighted-average cost when sold (returned goods come back at that cost). Profit & loss then takes off expenses and settlement discounts given, adds discounts received from suppliers, and adds or takes off stock adjustments and write-offs at cost. Purchases aren't an expense (they become cost when sold), and GST is shown apart, not as income.
65. **Aging:** worked out from each customer's, school's or supplier's ledger as of any date. Payments, returns and other credits settle the oldest charges first; what's left is aged from the day it was charged (0–30, 31–60, 61–90, over 90 days). A voided document is left out altogether, and anyone paid in advance isn't listed.
66. **Stock valuation** is as of now (no past dates): stock × weighted-average cost, and stock × the base unit's Retail price. Archived items still in stock count; stock below zero is listed but valued at nothing.
67. **Low stock & reorder:** active stock-tracked items at or below their alert level or out of stock, with the last 30 days' sales (less returns), how many days the stock lasts at that rate, and the last supplier and date (and cost, with *See cost prices*). It suggests no order quantity.
68. **Payment methods:** how the period's sales were paid (cash after change, card, bank transfer, on account, goods returned in exchanges), plus money received on account and refunds, by method and by account. Supplier payments, expenses and transfers are in the cash & bank summary instead.
69. **Exports and printing:** every report downloads as an Excel file with the same figures (amounts as numbers, so they can be totalled) and prints from the browser without the menu and filters. There's no PDF download.
70. **Statements:** customers, schools and suppliers have a printable A4 statement of account (balance brought forward, each entry with a running balance, balance at the end) for the dates chosen on their account page.
71. **Dashboard:** shop-wide sales, the 30-day chart, the payment mix and best sellers need *See every cashier's sales* or the sales reports; anyone else on the till sees only their own sales today. Gross profit and stock value need the financial reports. Sales figures there are after returns, GST included.
72. **Super Admin** sees how much each shop uses the system (invoices today and this month, shops selling, last sale, catalog and customer counts), never shops' rupee figures.
73. **Demo data:** a fresh `migrate:fresh --seed` sets Al-Noor up as of about three months ago and adds its trading since (`DemoHistorySeeder`), then today's Phase 4 demo.

Chosen while building Phase 6:

74. **Handing out access:** staff who manage staff or roles but aren't Shop Admins can only give roles, tick permissions and set discount limits within their own access, and can't edit, deactivate or reset the password of anyone whose role goes beyond it (a Shop Admin, say). Only Shop Admins can make Shop Admins. Before this, a "Manage staff" permission was enough to make yourself a Shop Admin.
75. **Activity log:** Shop Admins (*View the activity log*) see everything recorded in their shop, filtered by kind, person and dates: voids, discounts, price changes, PIN approvals, returns, stock adjustments, payments, purchases, staff and role changes, sign-ins and support sessions. The Super Admin's **Activity** page shows only platform events and what Super Admins did (support sessions included), not shops' own staff activity, in line with decision 72. Entries can't be edited or deleted.
76. **Sign-ins:** each staff sign-in is recorded, and so is a sign-in paused after 5 wrong passwords in a minute. Wrong passwords are also limited to 20 a minute from one address across all accounts, so many accounts can't be guessed from one place. Super Admin sign-ins are recorded in the portal's Activity.
77. **Herozi demo pages removed:** the template's demo pages (188 view files) and their route are gone. The SPA playground stays on local machines only.
78. **Error pages** in the app's style for "can't open this page" (403), "not found" (404), "page expired" (419), "too many tries" (429), "something went wrong" (500) and "back in a few minutes" (503, while an update is deployed).
79. **Going live:** no demo data in production. The first Super Admin is made with `php artisan bookdepot:create-admin` (it asks for the password, so it isn't left in the shell's history); the same command sets a new password for a Super Admin who forgot theirs. `migrate:fresh` and other commands that wipe the database refuse to run in production.
80. **Backups:** a gzipped `mysqldump` of the whole database every night at 02:30 Pakistan time, into `storage/app/backups`, keeping 14 days. Copying them off the server (rclone or similar) is set up on the server, as the deployment guide describes; restoring is a single command.
81. **Queue worker:** set up on the server (Supervisor) but nothing uses it yet: sales, imports and exports finish during the request.
82. **Browser security headers** on every page: no framing by other sites, no MIME sniffing, a strict referrer policy (signed invoice links don't leak) and HSTS over HTTPS. A proxy in front of the server (Cloudflare, a load balancer) is trusted only when listed in `TRUSTED_PROXIES`.
83. **Performance:** checked with one shop holding about 120,000 invoices and 250,000 stock movements over four years. Monthly reports and the dashboard answer in under 0.6 s, whole-year reports in 0.3–1.5 s. Three indexes were added for the stock movement report, the cash & bank summary and closing a shift, and the stock movement report was rewritten to read only the period's rows (same figures, about 3× faster).
84. **Time:** MySQL's own clock runs in Pakistan time (`DB_TIMEZONE`, default `+05:00`) whatever the server's timezone, so database defaults agree with the app.

**Landing page and demo site (Phase 7, agreed 2026-11-28)**

85. **The home page is a landing page** for shop owners: what BookDepot does, a day at the depot, the three roles, a few facts, and pricing on request. English only. "Find your shop" moved to `/login`, behind the landing page's **Sign in** button; shop sign-in pages are unchanged.
86. **Look:** warm and bookish (textbook-paper background, ink blue, kraft-brown accents), Literata for all text, and one moving moment: a till receipt for a school's Class 5 set printing out in the hero (when it comes into view; not at all for people who turn motion off). Designed with Anthropic's frontend-design skill guidance. The till picture is a real screenshot of the demo shop. The fonts load from Google Fonts.
87. **Contact is WhatsApp:** every contact button opens a chat with 923120883979 (`BOOKDEPOT_WHATSAPP`) with a first message typed, and a WhatsApp button stays in the corner with a short buzz every few seconds. Pricing says "message us"; no prices are shown.
88. **The demo is a separate site** (e.g. `demo.example.com`): a second copy of the code with its own database, so visitors never touch real shops' records. The real site's landing page links to it (`BOOKDEPOT_DEMO_URL`); without that setting the **Try as …** buttons are replaced by "Ask us for a demo on WhatsApp".
89. **One-click sign-in per role:** on the demo site (`BOOKDEPOT_DEMO=true`), `/try/shop-admin`, `/try/cashier` and `/try/inventory-manager` sign the visitor straight in to Al-Noor Book Depot as that role's staff member, with no password. They're "not found" anywhere else. Each one is recorded in the shop's activity log.
90. **What demo visitors can do:** use the shop as its staff would (sell, add products, take payments, run reports). Turned off, so no visitor locks out the rest: changing passwords, PINs or profiles, staff accounts, roles, and shop and print settings. A banner on every page says it's the demo, when it resets and, for staff who'll need it, the manager's PIN (1234).
91. **Nightly rebuild:** at 03:00 (`BOOKDEPOT_DEMO_RESET_TIME`) the demo site wipes its database and builds the demo shops again (`bookdepot:demo-reset`, about a minute, behind the "back in a minute" page). It refuses unless demo mode is on and every shop in the database is a demo shop. The demo site makes no backups and has no Super Admin.

**Product pictures and the picture till (Phase 8, agreed 2026-11-28)**

92. **Pictures are optional.** Every item can have one, and a variant can have its own where it looks different (the red pen); a variant without one shows the item's. An item without a picture shows a drawn stand-in: a cover in its top category's colour with its name (its initials when small). Imports and existing items keep working without pictures.
93. **Where pictures come from:** a file on the computer, or the phone's camera (the same button on a phone). The browser shrinks a photo before sending it, and the server redraws it as a WebP at most 800 px on the long side, the right way up and without location or camera data. Pictures are private to the shop: they're served only to its own signed-in staff.
94. **The till is full screen** (no side menu): a back arrow, the shop and shift, Return, Held, Sales, Shift, full screen, light/dark and the account menu across the top. Left: scan or search, category chips (sub-categories under their parent) and a grid of picture cards with price and stock. Right: the sale (customer, compact lines, totals) and a payment panel that slides over it (F9).
95. **Class sets replace "Deals":** a green **Class sets** chip lists this session's sets as picture cards (a collage of their items); a tap adds the whole set. Under **All** they come first when they're the chosen school's, or when the shop has six or fewer.
96. **Retail / Wholesale / School switch** on each sale: it starts at the customer's own level and the cashier can change it. A level that makes any item cheaper than the customer's own price needs someone allowed to *change item prices at the till* (a PIN when the cashier isn't); the sale records the level used and the activity log notes it.
97. **Scanning:** a barcode, SKU or ISBN in the search box (or typed with nothing selected, as a scanner does) goes straight in the cart; anything else narrows the grid. An item with sizes or colours opens a chooser with each variant's picture, price and stock.
98. **Demo pictures** are drawn (SVG) for the demo shops' made-up items; the nightly demo rebuild clears visitors' uploads with the rest.

**Loading spinners (agreed 2026-11-28)**

99. **Every button and link that waits shows it was pressed:** Herozi's spinning ring stays on it until the answer or the next page arrives, and it can't be pressed again meanwhile. A button with a label turns soft-coloured with the ring and "Please wait…". An icon-only button (the pencil and bin in tables, page numbers, the till's back arrow) shows the ring in place of its icon and keeps its size. A link (side menu, menus, tabs, text links) spins its icon, or shows a small ring after its text; a link that looks like a button is treated as a button. Things that act at once (opening a menu or a pop-up, switching a tab within the page, + / − at the till) get none. The landing page's Sign in and Try-as buttons get the same ring and "Please wait…".

---

## 4. Technical approach
- **Livewire 4.4** (installed in Phase 0) with Alpine.js, which ships with Livewire. Components are class-based (`app/Livewire/…` plus a Blade view); `config/livewire.php` makes `make:livewire` generate that style. Herozi's assets keep using Laravel Mix (`npx mix`, works on Node 24), so Vite isn't needed.
- **No-reload navigation:**
  - Every internal link uses `wire:navigate`.
  - The sidebar and topbar stay mounted across pages with `@persist`.
  - One `herozi-spa.js` file starts the plugins on `livewire:navigated` and destroys charts, Choices dropdowns, date pickers and tooltips on `livewire:navigating`.
  - Third-party widgets sit inside Alpine components with `init()`/`destroy()` and `wire:ignore`.
- **Tenancy:**
  - A `shops` table holds every shop. A `BelongsToShop` trait adds a global `ShopScope` to tenant models and fills in `shop_id` on create.
  - Middleware resolves `{shop:slug}`, checks that the logged-in user belongs to that shop and that the shop is active. It's registered as Livewire persistent middleware, so component updates are checked again.
  - Unique indexes include `shop_id`, and policies check ownership as a second line of defence.
  - Automated tests prove that Shop A can't see Shop B's data or log in through Shop B's page.
- **Auth:** Super Admins have their own `admins` table and `admin` guard (`/admin/login`). Shop staff use the `web` guard through `/shop/{slug}/login`, and their credentials are looked up only within that shop.
- **Data integrity:**
  - Every sale, purchase, payment and stock change runs in a database transaction with row locks.
  - `stock_movements` and `account_transactions` are append-only ledgers. Cached balances can be rebuilt from them.
  - Checkout can be safely retried without creating a duplicate sale.
  - Money is stored as exact decimals, never floats.
- **Phase 0 findings that later phases rely on:**
  - WAMP's MySQL creates MyISAM tables by default (no transactions, no row locks). `config/database.php` forces InnoDB; never remove that.
  - On every `wire:navigate`, Livewire removes `<html>` attributes that the server didn't render. Herozi keeps its theme (dark mode, sidebar mode) there, so `spa.js` restores them immediately.
  - Livewire's Back-button cache stores the raw page HTML. Every JavaScript widget must therefore be an Alpine component that cleans up in `destroy()` (`apexChart`, `choices`, `datePicker`, `x-tooltip` in `alpine-components.js`), never a script that runs once.
  - Choices.js v11 sends its value in a way `wire:model` misreads, and double-escapes labels. Always use the `choices` Alpine component, which handles both.
  - The playground at `/_dev/playground` (local only) exercises all of the above; re-check it after changing the shell.
- **Phase 1 rules every later module follows:**
  - Every business model uses the `BelongsToShop` trait: a fail-closed scope (no current shop means an exception, never another shop's rows), automatic `shop_id`, and no moving rows between shops. Shop users are the one exception (login has to find them first); the `shop.member` middleware checks their membership.
  - Outside a shop request (jobs, commands, seeders), wrap tenant work in `CurrentShop::runAs($shop, …)`. Use `CurrentShop::bypass()` only for deliberate cross-shop platform figures.
  - New permissions go in `App\Support\Permissions\PermissionRegistry`, then run `php artisan bookdepot:sync-permissions`. Pages check them with `can:` route middleware; actions inside components call `$this->authorize()`.
  - Anything a new shop needs (Cash in Hand in Phase 3, print settings in Phase 4, …) becomes an idempotent step in `ShopProvisioner`, so existing shops get it from the sync command too.
  - Sensitive actions are recorded with `Audit::record()`. During a support session it records the Super Admin "(as staff member)".
  - Guest pages (find shop, logins) and app pages load different Herozi layout scripts, so moving between them is always a full page load, never `wire:navigate`.
- **Phase 2 rules every later module follows:**
  - Stock changes only through `App\Services\Inventory\StockService::apply()`. It locks the variants (in id order) and their stock rows, refuses negative stock unless the shop allows it, keeps the weighted-average cost, and writes the append-only `stock_movements` ledger. Purchases (Phase 3) and sales and returns (Phase 4) call it with their own movement type and pass the bill or sale as the reference (add the model to the morph map in `AppServiceProvider`).
  - Products are created and edited only through `App\Services\Catalog\SaveProduct`, which the product form and the import share.
  - Money and quantities are decimal strings computed with `App\Support\Decimal` (bcmath), never floats. Views print them with `money()` and `qty()`.
  - Document numbers come from `App\Support\Sequence::nextNumber()` (per shop, locked, no gaps on rollback), e.g. `ADJ-00001`. Invoices, quotations and orders use it in Phase 4.
  - Prices: `ProductUnit::priceFor(PriceLevel)` falls back to Retail when a level price is blank. Use it everywhere a price is shown or charged.
  - Livewire pages that pick items use the `WithItemPicker` trait and `<x-item-picker>`: words match name, SKU, options or ISBN; Enter on an exact barcode or SKU picks at once (scanners).
  - Users without `products.view-cost` never receive cost figures: components leave cost fields empty and saving keeps the stored cost.
- **Phase 3 rules every later module follows:**
  - Money moves only through `App\Services\Money\AccountLedger::post()`, and customer/supplier balances change only through `PartyLedger::post()`. Each locks its row, adjusts the cached balance and appends to an append-only ledger (`account_transactions`, `party_ledger_entries`), so balances can always be rebuilt (`balanceFromLedger()`).
  - Lock order across the app: stock (`StockService`) → parties → accounts. Sales in Phase 4 follow it: stock out, then the credit part onto the customer's account, then the money into accounts.
  - The till's payment choices come from `Account::paymentOptions()` (cash, bank transfer, card per machine).
  - Saved documents are never edited. They use the `Voidable` trait and are cancelled through `App\Services\Money\VoidDocument`, which reverses whatever stock, party and account rows reference them; add new document types (sales, returns) there. Pages use the `ConfirmsVoid` trait and the `void-modal` partial.
  - Document numbers come from `App\Support\DocumentNumbers::next('kind')`, which holds every default prefix; a shop setting `numbering.<kind>` overrides one (Phase 4's settings page).
  - A payment made with or against a document links to it through `payments.document` (a bill or return now; a sale or order in Phase 4).
  - Outgoing stock with a known cost (returns to suppliers, voided purchases) uses `StockChange(atCost: true)`, which removes it at that cost and adjusts the average of what remains.
  - Forms use `<x-form.date>` and `App\Support\DateInput` (dd/mm/yyyy, no future dates); ledger pages use the `WithLedger` trait; history rows link documents with `DocumentLinks` (permission-aware).
  - Forms where barcodes are scanned stop Enter from submitting the form (scanners send Enter after each code).
- **Phase 4 rules every later module follows:**
  - Sales are recorded only through `App\Services\Sales\RecordSale` (the till's `Checkout`, and deliveries against orders) and customer returns only through `RecordSaleReturn`. Totals for sales, quotations and orders come from `SaleMath`; the till's `PosMath` (`resources/assets/js/bookdepot/pos.js`) repeats it step for step in whole paisa, so change both together (they were checked against each other on 3,000 random carts).
  - Sale lines keep `net_amount` (revenue without tax, after every discount), `tax_amount` and `unit_cost` (average cost per base unit when sold); return lines keep the same. Phase 5's profit is revenue less base quantity × unit cost, net of returns.
  - Lock order: invoice or order lines (returned or delivered quantities) → stock → parties → accounts. An exchange locks every item involved first, in id order.
  - Only the unpaid part of a sale goes on the customer's account; till payments are `sale_payments` posted to accounts as type Sale. A shift's expected cash comes from the Cash in Hand ledger (the cashier's rows during the shift).
  - Printed documents are built as a `PrintableDocument` (`fromSale`, `fromSaleReturn`, `fromQuotation`, `fromSalesOrder`) and rendered with `printing.receipt` or `printing.a4`; `PrintSettings::for($shop)` supplies defaults for anything not set.
  - A new kind of document gets its prefix in `DocumentNumbers::PREFIXES` and its name in `LABELS` (the settings page lists them).
  - Alpine components that call Livewire from their own modals keep references to their root element and component (Alpine resolves `$root` and `$wire` from the element that ran the action, which a closed modal no longer has). `$wire` isn't ready during `init()`.
  - On this Windows machine, Git Bash's `timeout` is Windows' own command: it doesn't run what follows it.
- **Phase 5 rules every later module follows:**
  - Report figures are worked out only in `App\Services\Reports\*` (`SalesReport`, `ItemSalesReport`, `PaymentsReport`, `ProfitAndLoss`, `AgingReport`, `StockReports`, `CashBankReport`, `PlatformActivity`). Pages, the dashboard and Excel exports all call them, so a figure has one definition.
  - Report pages use the `WithReportPeriod` trait and the `reports.partials.period` view (`App\Support\Reports\Period`), and an `export()` action returning `Spreadsheet::download()`. Amounts go in through `Spreadsheet::number()`; a heading key ending in `:money` or `:qty` formats that column.
  - A Livewire page's public properties reach its view under their own names and win over view data, so never pass view data named like a property (the reports pass the period as `$range`).
  - A chart whose data changes with the page's filters gets a `wire:key` made from its data, so Livewire replaces it and the chart is drawn again.
  - App pages print with the browser: controls get `d-print-none`; a line meant only for paper gets `d-none d-print-block`.
  - Views can use `Decimal::…` directly (aliased in `config/app.php`).
  - Platform figures use `CurrentShop::bypass()` and count shops' documents, never sum their money.
  - Seeders that build history move the clock with `Carbon::setTestNow()` for each event, and work out "today" once before they start.
- **Phase 6 rules every later change follows:**
  - Off a live server, loading a relation inside a loop is an error (`Model::preventLazyLoading`), so eager-load (`with`, `load`) whatever a list shows. In production it's allowed, just slower.
  - A new sensitive action calls `Audit::record()` with an event named `area.action`. If the area is new, add its prefix to a kind in `App\Support\ActivityKinds`, so the activity log can filter it.
  - Anything that gives or changes someone's access checks `App\Support\Permissions\Delegation` (`canGrant`, `canManage`, `withinOwn`).
  - Scheduled work goes in `routes/console.php`; the server runs `schedule:run` every minute.
  - New report queries are checked on a few years of data (EXPLAIN, timings). When MySQL ignores a covering index it should use, name it with `forceIndex()` and say why in a comment.
  - Production changes go through `php artisan bookdepot:sync-permissions` and `php artisan optimize` after `migrate` (the deployment guide's update script).
- **Phase 7 rules every later change follows:**
  - A new action that changes someone's sign-in or access, or the shop's own settings, starts with `if (Demo::refuses($this)) { return; }` (`App\Support\Demo`), so the public demo stays usable for everyone.
  - The landing page (`resources/views/landing.blade.php`, `public/landing/`) is standalone: no Herozi, Livewire or build step. Its copy describes real features only; when a feature it mentions changes, the page changes with it.
  - New demo shops go in both `DemoShopsSeeder` and `Demo::SHOPS`, or the nightly rebuild refuses to run.
- **Phase 8 rules every later change follows:**
  - Pictures go through `App\Services\Catalog\ProductImages` (uploads are redrawn as WebP; only code-drawn SVGs are stored as SVG) and are shown with `<x-product-picture>` (or the same `bd-standin` markup in pos.js). Deleting an item or variant deletes its picture files.
  - Till methods that only answer the browser's questions are `#[Renderless]`. In pos.js a binding reads either the cart or `calc`, never both: Alpine can run it before `recalc()` and not again, so anything it needs from the cart is copied into `calc` (`empty`, `payCount`…).
  - A `d-flex`/`d-block` class (Bootstrap's `!important`) on an element with `x-show` keeps it visible; put `x-show` on a wrapper instead.
- **Spinner rules every later change follows:**
  - Buttons and links get their spinner from `resources/assets/js/bookdepot/busy.js` with nothing added to the page, so don't add `wire:loading` spinners to buttons.
  - A button whose server call the script can't link to the press (one made after an `await`) gets `x-busy="expression"`, like the till's Complete button. An area that shows its own loading gets `data-no-busy`, like the till's chips, grid and price switch.
- **Packages:** `livewire/livewire` 4.4 and `spatie/laravel-permission` 6.25 (teams = shops); `picqer/php-barcode-generator` 3.3 (label barcodes as SVG) and `openspout/openspout` 4.28 (Excel/CSV import and the template; lighter than `maatwebsite/excel`). The audit trail (`audit_logs` table) and impersonation are small in-house pieces instead of `spatie/laravel-activitylog` and `lab404/laravel-impersonate`, since the needs are narrow.

---

## 5. Phase plan
Each phase ends with something you can click through and test, plus a git commit.

| Phase | Scope | What you can test |
|---|---|---|
| 0 · Groundwork | git init; Composer and npm install; MySQL database and `.env`; the Phase 0 fixes listed above; Livewire; app shell with the sidebar and topbar kept across pages, and the JS init/teardown layer | Moving between pages without reloads, with charts and dropdowns still working after each switch |
| 1 · SaaS foundation | Tenancy core; Super Admin portal (metrics, create/edit shops, suspend/reactivate, reset admin password, plan and expiry, impersonation with audit); per-shop branded login and "Find your shop"; roles and permission matrix; staff users; shop settings; seeders; isolation tests | Create a shop, log in to it, and confirm Shop B's credentials fail on Shop A's login page |
| 2 · Catalog & inventory | Categories and subcategories; products, variants and attributes (edition, publisher, class, subject, ISBN, size, colour, ruling, GSM); units and packs; price levels; SKU/barcode generation and labels; stock ledger; adjustments and write-offs; low-stock thresholds; Excel/CSV import; academic sessions and class sets | Add a uniform in several sizes, a register sold by the piece and by the dozen, and a Class 5 set |
| 3 · Parties, accounts & purchasing | Customers and schools (price level, credit limit, opening balance); suppliers; Cash in Hand and bank accounts (with card-machine mapping); transfers; expenses; purchase bills, supplier payments and purchase returns; customer and school payments; ledgers | Buy stock on credit, pay the supplier from a bank account, and check the balances |
| 4 · POS & documents | POS: search and scan, variant and unit picker, class-set loader, cart, discounts, price overrides, tax, hold/resume, customer picker, split and credit payments. Also: shifts; 80mm receipt and A4 invoice; Print & Invoice Settings with live preview; WhatsApp share; returns, exchanges and voids; quotations; sales orders delivered in parts | Ring up a sale paid partly in cash and partly by card, print both layouts, and close the shift |
| 5 · Dashboards & reports | Shop dashboard KPIs and charts; Super Admin charts; every report listed in §2 | Dashboard figures match the ledgers |
| 6 · Hardening & handover | Audit review; indexes and performance; VPS deployment guide (Nginx, PHP-FPM, MySQL, Supervisor queue worker, scheduler cron, SSL, backups); setup instructions and test credentials | A fresh install from the README works |
| 7 · Landing page & demo site | Public landing page with the roles and a WhatsApp button; "Find your shop" moved to `/login`; demo mode (one-click sign-in per role, lock-out changes turned off, banner, nightly rebuild); demo site guide | Open the landing page, press **Try as Cashier** and sell from the demo shop |
| 8 · Pictures & picture till | Item and variant pictures (upload or camera, shrunk, private per shop) with drawn stand-ins; full-screen till with category chips, picture grid, class-set cards, variant chooser, compact sale panel, payment panel and the Retail / Wholesale / School switch; drawn demo pictures | Add a photo to an item, then sell it from the picture grid at Wholesale prices |

---

## 6. Still open
- **Urdu print font:** bundle the Noto Nastaliq Urdu font file (SIL Open Font License) at `public/assets/fonts/NotoNastaliqUrdu-Regular.ttf`, or rely on each till computer having an Urdu font.
- **Platform name and main domain**, used for page titles, login pages and a "Powered by …" line on receipts. The working name until then is "BookDepot".
- **Platform logo.** A text logo is used until then.
- **Seed data** uses fictional shops, schools and publishers unless you want specific names.
- **Hosting:** which VPS provider and which domain BookDepot goes live on, and the demo site's address (e.g. `demo.` on the same domain); then follow [DEPLOYMENT.md](DEPLOYMENT.md), section 16 for the demo.
- **Landing page fonts:** Literata loads from Google Fonts, so visitors' browsers contact Google. It can be served from the app instead (the font files are under the SIL Open Font License) if you'd rather.
- **Code hosting:** the code is in a local git repository only. The server needs it from a private Git host (GitHub, GitLab or Bitbucket) or as an uploaded zip; the guide covers both.
- **Email:** none is sent. Forgotten staff passwords are reset by a Shop Admin, and Shop Admins' by the Super Admin. Emailed password resets or reports would need a mail provider.
