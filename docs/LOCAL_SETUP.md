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

## Things worth trying

- Sign in to Al-Noor with an Iqra account: it's refused (accounts belong to one shop).
- In the Super Admin portal, open a shop and use **Sign in as Shop Admin**: you get a support session with a banner and a way back; both ends appear in the shop's activity list.
- Suspend Al-Noor while a staff member is signed in: their next click signs them out.
- Sign in as the cashier: the Administration menu is hidden and /shop/al-noor/staff returns "forbidden".

## Useful commands

```powershell
php artisan test
```
```powershell
php artisan bookdepot:sync-permissions
```
The second one adds any new permissions and re-runs shop provisioning. Run it after pulling changes that add permissions.

Local-only developer pages: `/_dev/playground` (SPA checks) and `/_dev/herozi` (original template pages).
