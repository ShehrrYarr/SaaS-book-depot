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

The PHP setting `upload_max_filesize` limits import files (WAMP's default is 2 MB, plenty for a few thousand rows). Pages are noticeably slower with Xdebug loaded; turn it off in WAMP when you aren't debugging.

## Useful commands

```powershell
php artisan test
```
```powershell
php artisan bookdepot:sync-permissions
```
The second one adds any new permissions and re-runs shop provisioning (missing units, classes and the current session included). Run it after pulling changes that add permissions or provisioning steps.

Local-only developer pages: `/_dev/playground` (SPA checks) and `/_dev/herozi` (original template pages).
