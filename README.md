# BookDepot

A multi-tenant point-of-sale and back-office system for Pakistani book depots and school suppliers. Each shop gets its own sign-in page, staff, roles, stock, customers, suppliers, money accounts and reports; a Super Admin portal creates and looks after the shops.

Built with Laravel 12, Livewire 4 and the Herozi admin template, on MySQL.

## What it does

- **Point of sale:** a full-screen till with item pictures, category chips and class-set cards; barcode and ISBN scanning, a Retail / Wholesale / School price switch, packs (dozen, ream, box), class sets, discounts with role limits and an admin PIN override, split payments (cash, card, bank transfer, on account), held carts, returns and exchanges, shifts with cash counts, 80 mm receipts and A4 invoices, WhatsApp sharing
- **Catalog and stock:** items with pictures (photo or phone camera; optional per variant) and variants (sizes, colours, rulings), Retail/Wholesale/School prices, generated SKUs and barcodes, labels, Excel import, adjustments and write-offs, weighted-average cost
- **Schools:** class sets per school, class and session; quotations; orders delivered in parts
- **Money:** Cash in Hand and bank accounts, customer and supplier ledgers, payments, purchase bills and returns, transfers, expenses
- **Reports:** dashboard, sales, sales and profit by item, payment methods, profit and loss, receivable and payable aging, stock valuation, stock movement, reorder, cash and bank; Excel export and printing; customer and supplier statements
- **Control:** custom roles with a permission matrix, an activity log per shop, Super Admin support sessions (recorded), per-shop subscriptions
- **Landing page and demo:** a public page at `/` describing the app and its roles, with a WhatsApp button; an optional demo site where visitors try each role with one click (rebuilt every night)

The agreed scope and every design decision are in [docs/PROJECT_BRIEF.md](docs/PROJECT_BRIEF.md).

## Run it on your computer

You need PHP 8.2 or newer (with `bcmath`, `mbstring`, `pdo_mysql`, `zip`, `fileinfo`), Composer 2, MySQL 8, Node.js 18 or newer with Yarn 1, and Git. On Windows, [WAMP](https://www.wampserver.com/) provides PHP and MySQL.

1. Create two databases, `bookdepot` (the app) and `bookdepot_testing` (the automated tests), in MySQL (phpMyAdmin, or the `mysql` command line):

   ```sql
   CREATE DATABASE bookdepot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE bookdepot_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. In the project folder, install the dependencies and build the theme's assets:

   ```powershell
   composer install
   ```
   ```powershell
   yarn install
   ```
   ```powershell
   npx mix
   ```

3. Create the configuration file and its key. `.env.example` is already set up for a local MySQL with user `root` and no password; edit `DB_USERNAME` and `DB_PASSWORD` in `.env` if yours differ.

   ```powershell
   Copy-Item .env.example .env
   ```
   ```powershell
   php artisan key:generate
   ```

   (On macOS or Linux: `cp .env.example .env`.)

4. Create the tables and the demo data (this takes a minute or two), then start the app:

   ```powershell
   php artisan migrate --seed
   ```
   ```powershell
   php artisan serve
   ```

5. Open http://127.0.0.1:8000 for the landing page; its **Sign in** button (http://127.0.0.1:8000/login) is where staff type their shop code. The demo accounts (a Super Admin and three shops with staff, a catalog and three months of trading) are listed in [docs/LOCAL_SETUP.md](docs/LOCAL_SETUP.md), with things worth trying.

`php artisan migrate:fresh --seed` rebuilds the demo from scratch at any time (it wipes the local database).

## Put it on a server

[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) walks through a single Ubuntu VPS: Nginx, PHP-FPM, MySQL, SSL, the queue worker, the scheduler, nightly backups (and restoring them), updates, and a security checklist.

In production no demo data is created. The first Super Admin comes from:

```bash
php artisan bookdepot:create-admin
```

## Commands

| Command | What it does |
|---|---|
| `php artisan test` | Runs the automated tests (against `bookdepot_testing`, which they empty each run) |
| `php artisan bookdepot:create-admin` | Adds a Super Admin, or sets a new password for one |
| `php artisan bookdepot:sync-permissions` | Adds new permissions and set-up steps to every shop; run after each update |
| `php artisan bookdepot:backup` | Saves a compressed copy of the database to `storage/app/backups` and removes old copies (the scheduler runs it nightly) |
| `php artisan bookdepot:demo-reset` | Demo site only: wipes its database and builds the demo shops again (the scheduler runs it nightly there) |
| `npx mix` / `npx mix watch` | Builds the theme's CSS and JavaScript from `resources/assets` into `public/assets` |
| `vendor/bin/pint` | Formats the PHP code |

## How the code is organised

| Where | What |
|---|---|
| `app/Livewire/Shop`, `app/Livewire/Admin` | The pages: a shop's app and the Super Admin portal |
| `app/Services` | Everything that changes data: sales, returns, purchases, payments, stock, shops; and `Services/Reports` for every report figure |
| `app/Support` | Tenancy (`CurrentShop`), permissions, money arithmetic (`Decimal`), document numbers, printing, the audit trail |
| `app/Models` | Models; tenant models use the `BelongsToShop` trait, so a shop only ever sees its own rows |
| `resources/views` | Blade views; `printing/` holds the receipt, A4 invoice and statement layouts; `landing.blade.php` is the public landing page (its CSS and screenshot are in `public/landing`) |
| `resources/assets` | The Herozi theme plus BookDepot's own JavaScript (`js/bookdepot`), built by Laravel Mix |
| `routes/web.php` | Every page and the permission each needs; `routes/console.php` holds the scheduled tasks |
| `tests/Feature` | Tests by area: tenancy, catalog, money, sales, reports, hardening |
| `docs/` | The brief, local setup with demo accounts, and the deployment guide |

The rules each part of the code follows (one writer for stock, one for money, how reports get their figures, and so on) are listed phase by phase in section 4 of [docs/PROJECT_BRIEF.md](docs/PROJECT_BRIEF.md).
