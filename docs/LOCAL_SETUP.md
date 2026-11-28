# Local setup and demo accounts

For development machines only. The demo shops and accounts below are created by `DemoShopsSeeder`, which runs only when `APP_ENV` is `local` or `testing`. First-time setup (databases, `.env`, key) is in the [README](../README.md); putting it on a server is in [DEPLOYMENT.md](DEPLOYMENT.md).

## Run it

```powershell
composer install
```
```powershell
yarn install
```
```powershell
npx mix
```
```powershell
php artisan migrate:fresh --seed
```
```powershell
php artisan serve
```

Then open http://127.0.0.1:8000.

Requirements: PHP 8.2+, MySQL running with databases `bookdepot` and `bookdepot_testing` (utf8mb4), Node 18+.

## Demo accounts

Every demo password is `password`.

| Where | Sign-in page | Email | Role |
|---|---|---|---|
| Super Admin portal | /admin/login | admin@bookdepot.test | Super Admin |
| Al-Noor Book Depot (active) | /shop/al-noor/login | owner@al-noor.test | Shop Admin |
| | | cashier@al-noor.test | Cashier |
| | | stock@al-noor.test | Inventory Manager |
| Iqra Stationers (trial, ends in 5 days) | /shop/iqra/login | owner@iqra.test | Shop Admin |
| | | cashier@iqra.test | Cashier |
| City School Supplies (suspended) | /shop/city-school/login | owner@city-school.test | Shop Admin (login is blocked until reactivated) |

The home page (`/`) is the public landing page. Its **Sign in** button goes to `/login`, where you type a shop code (`al-noor`, `iqra`, `city-school`) to reach that shop's sign-in page.

## Demo catalog (Al-Noor)

Every demo shop starts with the book-depot categories, units and classes. Al-Noor also has a made-up catalog of about 65 items, each with a drawn picture (`DemoCatalogSeeder` and `DemoPictures`; publishers, brands and schools are fictional):

- Textbooks for Classes 4, 5, 6 and 9 (English, Maths, Urdu, Science, Social Studies, Islamiat, Computer, GK, Physics, Chemistry, Biology), a dictionary and an atlas, with ISBNs and school prices
- Copies and a diary; pencils, colour pencils, gel pens, markers and highlighters by colour; erasers and sharpeners by the box; a ruler, glue, scissors, a calculator, paints and brushes; a stapler, a clip file and document bags; school bags, water bottles and lunch boxes by colour; trousers and a sweater in sizes, a tie and socks; colour paper and flash cards
- Class sets for Green Valley's Class 4 and Class 6 and Sunrise Grammar's Class 5 as well
- To add the newer items to an older local Al-Noor shop without wiping it, run `DemoCatalogSeeder::seedShelves()` and `drawPictures()` for the shop (they skip what's already there); `migrate:fresh --seed` builds everything from scratch

The core the other demo seeders rely on:

- Four Class 5 textbooks with ISBNs and school prices
- **Register 200 pages**: three rulings, sold by the piece and by the dozen (wholesale prices too)
- **School shirt**: seven sizes, with size 24 low on stock
- **Roshan ball pen**: three colours, sold singly and by the box of 10; red is out of stock
- Chart paper (by the sheet and the packet), A4 paper (by the sheet and the ream), a geometry box, and book covering (a service, no stock)
- One write-off (two damaged registers)
- Schools **Green Valley School** and **Sunrise Grammar School**, and a **Class 5** set for Green Valley in the current session

Al-Noor's money and purchasing (`DemoAccountsSeeder`, also made up):

- **Cash in Hand** (opening Rs. 35,000) and **Meezan Bank** with the card machine "Meezan POS"
- Suppliers **Urdu Bazaar Book Distributors** (opening balance, a textbook bill on credit, a payment from the bank, a return of two misprinted books) and **Noor Paper Mills** (a register bill paid partly in cash)
- Green Valley School on School prices with a credit limit, an opening balance and a part payment; a teacher who paid by card; a photocopy shop on Wholesale prices
- Two expenses and a cash deposit into the bank

Al-Noor's catalog and accounts are set up as of about three months ago. Its trading since then (`DemoHistorySeeder`), so the dashboard and reports have history:

- A cashier's shift six days a week with counter sales in cash or by card; most counts are exact, a few are a little over or short
- Green Valley and Sunrise buying class sets on account every few days and paying about half of what they owe by bank each month
- Weekly restocks on credit from Urdu Bazaar Book Distributors (textbooks) and Noor Paper Mills (registers, pens, paper), about half paid each month
- Rent from the bank on the 5th, electricity in cash on the 12th, tea on Saturdays, and Saturday cash deposits into the bank
- Uniforms and the geometry box aren't restocked, so they show up on the reorder report

Al-Noor's selling today (`DemoSalesSeeder`):

- A closed shift by the cashier with four sales (cash with change, the Class 5 booklist paid by card and cash, a dozen registers on Mrs. Farah's account) and a returned pen; the count came out Rs. 20 short
- An open quotation for Sunrise Grammar School, and a Green Valley School order with a Rs. 10,000 advance and its first delivery
- The owner's approval PIN is `1234` (demo only)

## Things worth trying

- Sign in to Al-Noor with an Iqra account: it's refused (accounts belong to one shop).
- In the Super Admin portal, open a shop and use **Sign in as Shop Admin**: you get a support session with a banner and a way back; both ends appear in the shop's activity list.
- Suspend Al-Noor while a staff member is signed in: their next click signs them out.
- Sign in as the cashier: the Administration menu is hidden and /shop/al-noor/staff returns "forbidden".

**Catalog and stock (Phase 2)**, signed in as the Al-Noor owner:

- **Products → Add item**: turn on "Comes in sizes…", type `24, 26, 28` and press Enter to create the sizes; fill the first row's price and use the ↓ buttons to copy it down. Add a pack (e.g. Dozen) and its price is suggested.
- **Adjustments → New adjustment**: type a barcode from a product page and press Enter, as a scanner would. Scanning it again adds one more; a pack's barcode adds that pack.
- **Write off stock** more than is on hand: it's refused unless Shop settings → Inventory allows negative stock.
- **Stock levels**: the Low stock and Out of stock cards filter the list.
- **Print labels**: add items, pick a label size, and open the printable sheet.
- **Class sets → Copy to another session**: copies this year's sets into next year.
- **Products → Import**: download the template, fill a few rows, upload it, and check the report before importing.
- Sign in as the cashier: products and stock are visible but cost prices aren't, and there's no Adjustments menu.

**Customers, suppliers and money (Phase 3)**, signed in as the Al-Noor owner:

- **Purchase bills → New bill**: pick a supplier, scan or search items, switch a line to Dozen, add a trade discount % and freight, pay part from the bank. The bill shows each item's landed cost; the item's average cost and stock change with it.
- **Return items** from that bill: each line is limited to what's left of it. Then **Void** the return and see stock and the supplier's balance go back.
- **Suppliers → a supplier**: the account lists every bill, payment and return with a running balance; filter it by dates.
- **Schools → Green Valley School → Receive payment**: try Card (it goes into Meezan Bank) and a small discount.
- **Cash & bank**: balances per account; open one for its transactions. **Transfers** moves cash into the bank; **Expenses** has its own categories.
- **Shop settings → Customers & credit**: whether going over a credit limit only warns or blocks (used by the till in Phase 4).
- Sign in as the cashier: they can receive payments and see customers' balances, but can't refund, void, or open suppliers, purchases or accounts.

**Selling and documents (Phase 4)**, signed in as the Al-Noor owner (or the cashier, who has to open a shift first):

- **Point of sale**: open a shift, scan or search items, switch a register to Dozen, press F4 and pick Green Valley School (prices change to School), then pay part by card and tap a cash amount: the change shows. Complete, then print the receipt (F9) or the A4 invoice, or share it on WhatsApp.
- **Class set** adds the Class 5 booklist with the optional geometry box unticked. **Held** keeps a cart for later, at any till.
- **Return**: type or scan an invoice number, choose what comes back, then add new items for an exchange; the customer pays or gets back the difference (or it comes off their account).
- Sign in as the cashier and give more than a 10% discount: the till asks for an approval PIN (the owner's is `1234`).
- **Shifts → your shift**: type the cash counted to see it over or short, then close the shift.
- **School orders → SO-00001 → Deliver** the remaining readers; voiding that invoice puts them back on the order. **Quotations → QT-00001 → Make it an order.**
- **Print & invoices** (Administration): type a header line in Urdu and watch the receipt and A4 previews; change a document prefix.
- **Shop settings → Sales, tax & credit**: switch prices to include GST.

**Dashboards and reports (Phase 5)**, signed in as the Al-Noor owner:

- **Dashboard**: today's and this month's sales (against the same days last month), gross profit, the last 30 days as a chart, how this month's sales were paid, best sellers, who owes the most and the latest sales.
- **Reports** (in the menu) lists every report. Try **Sales summary** with "Choose dates" over three months: it groups by month. **By customer** ranks the schools.
- **Sales & profit by item**: switch to **By category**, sort by profit or margin.
- **Profit & loss**: revenue, cost of goods, expenses and net profit, with the last six months as a chart.
- **Receivable aging** and **Payable aging**: what's owed, split by age; change "As of" to a past date.
- **Stock valuation**, **Stock movement by item** (click an item for its stock history), **Low stock & reorder**, **Payment methods**, **Cash & bank summary**.
- Every report has **Excel** and **Print** buttons.
- **Schools → Green Valley School → Print statement** prints its account for the dates chosen.
- Sign in as the inventory manager (`stock@al-noor.test`): the sales and stock reports open, but there's no cost, profit, aging or valuation. The cashier has no reports and sees only their own sales on the dashboard.
- **Super Admin → Dashboard**: invoices per month across shops, the busiest shops and each shop's usage (counts only).

**Hardening (Phase 6)**, signed in as the Al-Noor owner:

- **Activity log** (Administration): every void, discount, price change, PIN approval, return, adjustment, payment, staff and role change and sign-in, newest first. Filter by kind ("Sales & till", "Staff, roles & sign-ins"…), by person or by dates, and open a row's details (amounts, what changed, the computer's address).
- **Roles → New role** "Supervisor" with *Manage staff accounts* and *Manage roles and permissions* plus a few till permissions; give it to a new staff member and sign in as them. They can't make anyone a Shop Admin, give a role with more access than their own, or touch the owner's account (it shows "Shop Admin only"); on the roles page, permissions they don't have are greyed out.
- Type a wrong password five times on a shop's sign-in page: the sign-in pauses for a minute, and the activity log records it.
- Open a page that doesn't exist (e.g. `/shop/al-noor/nothing`), or the Staff page as the cashier: the error pages match the app.
- **Super Admin → Activity**: Super Admin sign-ins, shop changes and support sessions; a shop's own staff activity stays with the shop.

Commands to try locally (the backup needs WAMP's `mysqldump`, which isn't on the PATH: set `BACKUP_MYSQLDUMP=C:/wamp64/bin/mysql/mysql9.1.0/bin/mysqldump.exe` in `.env`):

```powershell
php artisan bookdepot:backup
```
```powershell
php artisan bookdepot:create-admin
```

**Pictures and the picture till (Phase 8):**

- `php artisan migrate` adds the picture columns. The seeded demo items get their drawn pictures with `php artisan migrate:fresh --seed` (it wipes the local data); until then they show coloured stand-in covers.
- As the owner, edit an item: **Picture → Add a picture** (on a phone it can take a photo). With sizes or colours, each variant row has its own small picture button. The products list and the item's page show the pictures.
- As the cashier, open **Point of sale**: the till fills the screen. Tap the **Class sets** chip or a category, tap a card (the pen opens a colour chooser), scan or type a barcode or ISBN with nothing selected, switch the sale to **Wholesale**, and press **F9** (or **Pay**) to take the money.

**Landing page and demo mode:**

- Open http://127.0.0.1:8000: the landing page. On a wide screen the receipt prints out as the page opens; on a phone it prints when you scroll to it. The WhatsApp buttons (and the one in the corner, which gives a little buzz every few seconds) open a chat with the BookDepot number. Without a demo site set up there are no **Try as …** buttons, only "Ask us for a demo on WhatsApp".
- To see the demo site's side, add `BOOKDEPOT_DEMO=true` to `.env` (take it out again afterwards). The landing page then shows **Try as Shop Admin / Cashier / Inventory Manager**; each one signs you in to Al-Noor as that person with no password. Every page shows the demo banner with the manager PIN (1234). Changing your password or PIN, staff, roles, or shop and print settings says it's turned off in the demo.
- Don't run `php artisan bookdepot:demo-reset` on your local database unless you want it wiped: with demo mode on, it rebuilds the demo shops from scratch and the local Super Admin account is lost (`php artisan db:seed --class=SuperAdminSeeder` brings it back).

An existing local database picks up Phase 6 with `php artisan migrate` (three new indexes; no data changes). Off a live server, loading a relation inside a loop now stops with an error naming it, so N+1 queries are caught while building.

Phase 5 has no new tables. An existing local database already shows every report, but its history starts the day it was seeded; `php artisan migrate:fresh --seed` rebuilds the demo with three months of history (it wipes the local data).

An existing local database picks up Phase 4 with `php artisan migrate` (the demo sales come with `migrate:fresh --seed`). Receipts print from Chrome; for printing without a dialog, start Chrome on the till computer with `--kiosk-printing` and make the receipt printer its default.

An existing local database picks up Phase 3 with `php artisan migrate` and then `php artisan bookdepot:sync-permissions` (which adds Cash in Hand, the Walk-in Customer and expense categories to every shop). The demo money data comes with `php artisan migrate:fresh --seed`.

The PHP setting `upload_max_filesize` limits import files (WAMP's default is 2 MB, plenty for a few thousand rows). Pages are noticeably slower with Xdebug loaded; turn it off in WAMP when you aren't debugging.

## Useful commands

```powershell
php artisan test
```
```powershell
php artisan bookdepot:sync-permissions
```
The second one adds any new permissions and re-runs shop provisioning (missing units, classes, the current session, Cash in Hand, the Walk-in Customer and expense categories included). Run it after pulling changes that add permissions or provisioning steps.

Local-only developer page: `/_dev/playground` (SPA checks). The original Herozi demo pages were removed in Phase 6.
