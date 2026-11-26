# Local setup and demo accounts

For development machines only. The demo shops and accounts below are created by `DemoShopsSeeder`, which runs only when `APP_ENV` is `local` or `testing`.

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

On the home page, type a shop code (`al-noor`, `iqra`, `city-school`) to reach that shop's sign-in page.

## Demo catalog (Al-Noor)

Every demo shop starts with the book-depot categories, units and classes. Al-Noor also has a small made-up catalog (`DemoCatalogSeeder`; publishers, brands and schools are fictional):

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

Local-only developer pages: `/_dev/playground` (SPA checks) and `/_dev/herozi` (original template pages).
