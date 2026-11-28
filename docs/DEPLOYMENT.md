# Deploying BookDepot to a VPS

A step-by-step guide for one Ubuntu server running everything: Nginx, PHP-FPM, MySQL, the queue worker (Supervisor), the scheduler (cron), free SSL (Let's Encrypt) and nightly backups. Section 16 adds the public demo site on the same server.

Commands are for **Ubuntu 24.04 LTS**. Run them as a normal user with `sudo`, not as root. Replace these placeholders throughout:

| Placeholder | Meaning |
|---|---|
| `app.example.com` | The domain BookDepot will be served from |
| `deploy` | The Linux user that owns the code |
| `/var/www/bookdepot` | Where the code lives |
| `STRONG-DB-PASSWORD` | A long random password for the database user |

---

## 1. The server

- **Size:** 2 vCPU and 2 GB RAM handle several shops; 4 GB is comfortable once there are dozens. Choose a data centre close to Pakistan (Singapore, Mumbai, Dubai or Frankfurt) for low latency at the till.
- **DNS:** point an `A` record for `app.example.com` at the server's IP address before step 7 (SSL).
- **Timezone:** Pakistan time, so logs, cron times and MySQL agree with the app.

```bash
sudo timedatectl set-timezone Asia/Karachi
sudo apt update && sudo apt upgrade -y
sudo apt install -y unattended-upgrades && sudo dpkg-reconfigure -f noninteractive unattended-upgrades
```

### Firewall and SSH

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

Sign in with an SSH key, then set `PasswordAuthentication no` and `PermitRootLogin no` in `/etc/ssh/sshd_config` and run `sudo systemctl restart ssh`. Keep a second SSH session open while you test this.

## 2. Software

```bash
sudo apt install -y nginx mysql-server supervisor git unzip curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-bcmath \
  php8.3-curl php8.3-zip php8.3-intl php8.3-gd php8.3-opcache

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node.js 20 LTS and Yarn 1, to build the theme's CSS and JavaScript
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
sudo npm install -g yarn
```

BookDepot needs PHP 8.2 or newer; Ubuntu 24.04 ships 8.3. `bcmath` is required: every amount is calculated with it.

### PHP settings

Create `/etc/php/8.3/fpm/conf.d/90-bookdepot.ini`:

```ini
memory_limit = 256M
upload_max_filesize = 12M
post_max_size = 16M
max_execution_time = 120
expose_php = Off

opcache.enable = 1
opcache.memory_consumption = 192
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
```

With `validate_timestamps = 0`, PHP keeps running the old code until PHP-FPM is reloaded; the update script in step 11 reloads it. Then:

```bash
sudo systemctl restart php8.3-fpm
```

## 3. MySQL

```bash
sudo mysql_secure_installation
sudo mysql
```

In the MySQL prompt:

```sql
CREATE DATABASE bookdepot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bookdepot'@'localhost' IDENTIFIED BY 'STRONG-DB-PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, LOCK TABLES, TRIGGER, SHOW VIEW, EVENT ON bookdepot.* TO 'bookdepot'@'localhost';
GRANT PROCESS, RELOAD ON *.* TO 'bookdepot'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

`PROCESS`, `RELOAD` and `LOCK TABLES` let the nightly backup (`mysqldump`) run as the same user. MySQL listens only on localhost by default; keep it that way. The app always creates InnoDB tables (transactions and row locks), whatever the server default.

## 4. The code

Create the directory, owned by `deploy` and readable by the web server's group:

```bash
sudo mkdir -p /var/www/bookdepot
sudo chown deploy:www-data /var/www/bookdepot
```

Then get the code there in one of two ways:

- **From your private Git repository** (GitHub, GitLab or Bitbucket, private): `git clone <your-repo-url> /var/www/bookdepot`. Use a read-only deploy key on the server.
- **Without Git hosting:** on your own computer, `git archive --format=zip -o bookdepot.zip HEAD`, copy the zip to the server (`scp`), and unzip it into `/var/www/bookdepot`.

## 5. Configuration (.env)

```bash
cd /var/www/bookdepot
cp .env.example .env
chmod 640 .env
```

Edit `.env` and set at least these:

```dotenv
APP_NAME=BookDepot
APP_ENV=production
APP_DEBUG=false
APP_URL=https://app.example.com
APP_TIMEZONE=Asia/Karachi

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=30

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bookdepot
DB_USERNAME=bookdepot
DB_PASSWORD=STRONG-DB-PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=480
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true

CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log

# Shown on a shop's sign-in page when it is suspended or expired
BOOKDEPOT_SUPPORT_NAME="BookDepot support"
BOOKDEPOT_SUPPORT_PHONE="+92 300 0000000"
BOOKDEPOT_SUPPORT_EMAIL=support@example.com

# The landing page: the WhatsApp number its buttons open (digits, country code first),
# and the demo site its "Try as …" buttons go to (section 16; leave it out until it's set up)
BOOKDEPOT_WHATSAPP=923120883979
BOOKDEPOT_DEMO_URL=https://demo.example.com

# Nightly backups (defaults shown)
BACKUP_PATH=/var/www/bookdepot/storage/app/backups
BACKUP_KEEP_DAYS=14
BACKUP_TIME=02:30
```

Notes:

- `SESSION_LIFETIME` is in minutes: 480 keeps a till signed in through an 8-hour shift. Shorten it if computers are shared.
- Only set `TRUSTED_PROXIES` if a load balancer or Cloudflare sits in front of the server (its addresses, comma-separated). With Nginx on the same server as here, leave it out.
- `APP_KEY` is created in the next step. **Keep a copy of the whole `.env` somewhere safe, away from the server:** the WhatsApp invoice links customers already have stop working if `APP_KEY` changes.

## 6. Install

As `deploy`, in `/var/www/bookdepot`:

```bash
composer install --no-dev --optimize-autoloader
yarn install --frozen-lockfile
npx mix --production
php artisan key:generate
php artisan migrate --force
php artisan bookdepot:sync-permissions
php artisan bookdepot:create-admin
php artisan optimize
```

- `npx mix --production` builds `public/assets` (the theme's CSS, JavaScript and images) from `resources/assets`.
- `bookdepot:create-admin` asks for the first Super Admin's email, name and password (12 characters or more), so run it in an SSH terminal. Run it again any time to add another Super Admin or set a new password for one. For a scripted install instead, `SEED_SUPER_ADMIN_EMAIL=… SEED_SUPER_ADMIN_PASSWORD=… SEED_SUPER_ADMIN_NAME=… php artisan db:seed --force` creates the same account (it refuses the demo defaults).
- `optimize` caches the configuration, routes and views. After any later change to `.env`, run `php artisan optimize` again.
- Demo shops are never created in production; `migrate:fresh`, `db:wipe` and similar commands refuse to run there.

Let the web server write to `storage` and `bootstrap/cache`:

```bash
sudo chown -R deploy:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} +
```

## 7. Nginx and SSL

Create `/etc/nginx/sites-available/bookdepot`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name app.example.com;
    root /var/www/bookdepot/public;
    index index.php;

    charset utf-8;
    client_max_body_size 16M;
    server_tokens off;

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Theme files: cached for a day (they change only when you deploy).
    location /assets/ {
        expires 1d;
        access_log off;
        try_files $uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 120;
    }

    # .env, .git and other hidden files are never served.
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable it and get a certificate (Certbot rewrites the file for HTTPS and renews the certificate automatically):

```bash
sudo ln -s /etc/nginx/sites-available/bookdepot /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d app.example.com --redirect -m you@example.com --agree-tos
sudo certbot renew --dry-run
```

The app itself adds the security headers (no framing by other sites, no MIME sniffing, a strict referrer policy and, over HTTPS, HSTS).

## 8. Queue worker (Supervisor)

BookDepot doesn't queue anything yet: sales, imports and exports all run during the request. The worker is set up now so later background work (emailed reports, for example) runs without a server change.

Create `/etc/supervisor/conf.d/bookdepot-worker.conf`:

```ini
[program:bookdepot-worker]
command=php /var/www/bookdepot/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
numprocs=1
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/bookdepot/storage/logs/worker.log
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

## 9. Scheduler (cron)

One cron entry runs everything in `routes/console.php`: the nightly database backup (02:30 Pakistan time) and a weekly clean-up of failed jobs. (On the demo site, section 16, it rebuilds the demo shops instead of backing up.)

```bash
sudo crontab -u www-data -e
```

Add:

```cron
* * * * * cd /var/www/bookdepot && php artisan schedule:run >> /dev/null 2>&1
```

Check it with `php artisan schedule:list`.

## 10. Backups

**What needs backing up:**

| What | Where | How |
|---|---|---|
| The database (every shop's data) | MySQL | `bookdepot:backup` every night, into `storage/app/backups` |
| Uploaded shop logos and product pictures | `storage/app/private` (pictures in `product-images/`) | Copy off the server (below) |
| `.env` (holds `APP_KEY`) | `/var/www/bookdepot/.env` | Keep a copy off the server; it rarely changes |

The nightly backup is a gzipped `mysqldump` (consistent, without locking the tables), named like `bookdepot-2026-11-28-023000.sql.gz`. Backups older than `BACKUP_KEEP_DAYS` are removed, but the newest is always kept. Run one by hand any time:

```bash
cd /var/www/bookdepot && sudo -u www-data php artisan bookdepot:backup
```

A failed backup is written to `storage/logs`.

### Copy backups off the server

A backup that lives only on the server is lost with the server. Copy `storage/app` somewhere else every night after the backup, for example with [rclone](https://rclone.org) to Backblaze B2, Amazon S3, Google Drive or another server:

```bash
sudo apt install -y rclone
sudo -u www-data rclone config        # set up a remote called "offsite"
sudo crontab -u www-data -e
```

```cron
30 3 * * * rclone copy /var/www/bookdepot/storage/app offsite:bookdepot --exclude "framework/**" >> /dev/null 2>&1
```

Also turn on your VPS provider's weekly snapshots, if it offers them.

### Restoring

Restore into an empty database (a new one, or after dropping and re-creating `bookdepot`):

```bash
php artisan down
gunzip -c storage/app/backups/bookdepot-2026-11-28-023000.sql.gz | mysql -u bookdepot -p bookdepot
php artisan optimize:clear && php artisan optimize
php artisan up
```

Practise a restore into a spare database every few months, so you know the backups work.

## 11. Deploying updates

Save this as `/var/www/bookdepot/deploy.sh` (it isn't part of the repository), make it executable (`chmod +x deploy.sh`) and run it as `deploy` after each update:

```bash
#!/usr/bin/env bash
set -euo pipefail
umask 002                               # new files stay writable by the web server's group
cd /var/www/bookdepot

php artisan down --retry=30

git pull --ff-only                      # or unzip the new release over the old one
composer install --no-dev --optimize-autoloader
yarn install --frozen-lockfile
npx mix --production
php artisan migrate --force
php artisan bookdepot:sync-permissions  # new permissions and shop set-up steps
php artisan optimize

sudo systemctl reload php8.3-fpm        # load the new code (opcache)
php artisan queue:restart

php artisan up
```

While it runs, visitors see a "Back in a few minutes" page. A database backup before a large update is cheap insurance: `php artisan bookdepot:backup`.

To let `deploy` reload PHP-FPM without a password, add a sudoers rule with `sudo visudo -f /etc/sudoers.d/bookdepot`:

```
deploy ALL=NOPASSWD: /usr/bin/systemctl reload php8.3-fpm
```

## 12. After installing

1. Open `https://app.example.com/admin/login` and sign in as the Super Admin you created. (`https://app.example.com/` itself is the public landing page.)
2. **Shops → New shop**: name, shop code (it becomes the address, e.g. `/shop/al-noor`), plan, expiry and the shop owner's account. The owner's password is shown once; pass it on securely.
3. The owner signs in at `https://app.example.com/shop/<code>/login` (or types the code at `https://app.example.com/login`, the landing page's **Sign in** button), then fills in **Shop settings** and **Print & invoices**, adds staff, products, customers and suppliers.
4. On each till computer, use Chrome. For receipts without a print dialog, start Chrome with `--kiosk-printing` and make the receipt printer the default printer.

## 13. Keeping an eye on it

- **Health check:** `https://app.example.com/up` answers `200` while the app and database are fine. Point a free uptime monitor (UptimeRobot, Better Stack) at it.
- **Logs:** `storage/logs/laravel-YYYY-MM-DD.log` (one file a day, kept for `LOG_DAILY_DAYS`).
- **Activity:** the Super Admin portal's **Activity** page lists Super Admin sign-ins, shop changes and support sessions; each shop's **Activity log** (Shop Admins) lists voids, discounts, price changes, PIN approvals, stock adjustments, payments, staff and role changes and sign-ins.
- **Disk space:** `df -h` now and then; backups and logs are pruned automatically.

## 14. Security checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false` (never show error details to visitors)
- [ ] HTTPS works and `http://` redirects to it; `SESSION_SECURE_COOKIE=true`
- [ ] `.env` is `640` and not reachable from the web (`https://app.example.com/.env` gives 403)
- [ ] Firewall on (SSH, HTTP, HTTPS only); SSH by key, root login off
- [ ] MySQL only on localhost, the app's own user (not root)
- [ ] Backups copied off the server, and a restore tried once
- [ ] Super Admin passwords are long and not used anywhere else
- [ ] Automatic security updates on (`unattended-upgrades`)

## 15. Troubleshooting

| Symptom | Likely cause |
|---|---|
| "This page has expired" right after signing in | `SESSION_SECURE_COOKIE=true` while browsing over `http://`, or `APP_URL` doesn't match the address in the browser |
| 500 error, blank page | `storage/logs/laravel-*.log` says why. Often permissions on `storage` or `bootstrap/cache` (step 6) |
| Changes to `.env` have no effect | Run `php artisan optimize` (the configuration is cached) |
| New code doesn't show up | Reload PHP-FPM (`opcache.validate_timestamps = 0`) |
| Pages load without styling | `npx mix --production` wasn't run, so `public/assets` is missing |
| Wrong visitor IPs in the activity log, or http links behind Cloudflare | Set `TRUSTED_PROXIES` |
| Times an hour or more off | Server timezone (step 1), `APP_TIMEZONE` and `DB_TIMEZONE` (default `+05:00`) must agree |
| Landing page's "Try as …" buttons missing | `BOOKDEPOT_DEMO_URL` isn't set on the real site (then run `php artisan optimize`) |
| `/try/cashier` on the demo site says "not found" | `BOOKDEPOT_DEMO=true` is missing from the demo's `.env`, or the demo shops haven't been built (`php artisan bookdepot:demo-reset`) |

## 16. The demo site

The landing page's **Try as Shop Admin / Cashier / Inventory Manager** buttons open a separate demo site, for example `https://demo.example.com`. It is a second copy of the same code with **its own database**, so visitors never come near a real shop's records. It can live on the same server.

On the demo site, each button signs the visitor straight in to the made-up shop *Al-Noor Book Depot* (with about three months of sales) as Bilal Ahmed (Shop Admin), Sana Iqbal (Cashier) or Usman Tariq (Inventory Manager). Visitors can sell, add products, take payments and run reports. Changing passwords, PINs, staff, roles and shop or print settings is turned off, so no visitor can lock the others out. A banner on every page says it's the demo and gives the manager's approval PIN. Every night the whole database is wiped and the demo shops are built again.

1. **Database.** Create a second database and user as in step 3, e.g. `bookdepot_demo`, with its own password. Never point the demo at the real database: it is wiped every night. (The nightly rebuild refuses to run if it finds any shop that isn't one of the demo shops, and does nothing unless `BOOKDEPOT_DEMO=true`.)
2. **Code.** A second copy as in step 4, in `/var/www/bookdepot-demo`.
3. **`.env`.** As in step 5, with these differences:

   ```dotenv
   APP_URL=https://demo.example.com
   DB_DATABASE=bookdepot_demo
   DB_USERNAME=bookdepot_demo
   DB_PASSWORD=ANOTHER-STRONG-PASSWORD

   # This copy is the demo: one-click sign-in, changes that lock people out turned off,
   # and the nightly rebuild (Pakistan time)
   BOOKDEPOT_DEMO=true
   BOOKDEPOT_DEMO_RESET_TIME=03:00
   ```

   Leave `BOOKDEPOT_DEMO_URL` out here. **Never set `BOOKDEPOT_DEMO=true` on the real site.**
4. **Install and build the demo shops** (instead of step 6's list):

   ```bash
   composer install --no-dev --optimize-autoloader
   yarn install --frozen-lockfile
   npx mix --production
   php artisan key:generate
   php artisan bookdepot:demo-reset --force
   php artisan optimize
   ```

   Then set the folder permissions as in step 6. The demo has no Super Admin; it doesn't need one.
5. **Nginx and SSL.** Create `/etc/nginx/sites-available/bookdepot-demo` with the server block shown in step 7 (not the live file, which Certbot has changed), with `server_name demo.example.com;` and `root /var/www/bookdepot-demo/public;`. Link it into `sites-enabled`, check with `sudo nginx -t`, reload Nginx, and run `sudo certbot --nginx -d demo.example.com --redirect`.
6. **Scheduler.** Add a second line to the same crontab (step 9):

   ```cron
   * * * * * cd /var/www/bookdepot-demo && php artisan schedule:run >> /dev/null 2>&1
   ```

   It rebuilds the demo at 03:00 each night, which takes about a minute; visitors see the "back in a minute" page meanwhile. The demo makes no backups and needs no queue worker.
7. **Point the real site at it.** In the real site's `.env`, set `BOOKDEPOT_DEMO_URL=https://demo.example.com`, then `php artisan optimize`. The landing page now shows the **Try as …** buttons.

Update the demo copy the same way as the real one (section 11), in its own folder. To rebuild it by hand at any time: `php artisan bookdepot:demo-reset` (it asks first).

## 17. In a subfolder of a shared Apache server

Sections 1–16 give BookDepot a server of its own. It can instead live in a subfolder of a server that already runs other Laravel apps with Apache, for example `http://23.230.253.206/sbdms`, without touching them: it gets its own folder, database, Apache file and cron file.

1. **Code and database:** clone into its own folder (e.g. `/var/www/SaaS-BookDeputManagmentSystem`) and create its own MySQL database and user (step 3).
2. **`.env`** (step 5), plus the subfolder settings. Over plain `http://`, secure cookies must stay off:

   ```dotenv
   APP_URL=http://23.230.253.206/sbdms
   ASSET_URL=/sbdms
   SESSION_PATH=/sbdms
   SESSION_COOKIE=sbdms_session
   SESSION_SECURE_COOKIE=false
   ```

   `SESSION_PATH` and `SESSION_COOKIE` keep its sign-ins apart from the other apps on the same address. `ASSET_URL` is also read by the build, so the theme's icon fonts are fetched from `/sbdms/fonts/…`.
3. **Build and install** as in step 6 (`npx mix --production` after `.env` is in place). Run `artisan` commands as the web server's user, so the log files they create stay writable: `runuser -u www-data -- php artisan migrate --force`.

   **Don't cache the routes here:** in a subfolder, Laravel's route cache misreads the app's own front page (`/sbdms/` answers "405 Method Not Allowed"). Instead of `php artisan optimize`, run `php artisan config:cache`, `php artisan event:cache` and `php artisan view:cache` (and `php artisan route:clear` if routes were cached).
4. **Apache:** a file of its own, `/etc/apache2/conf-available/sbdms.conf`, then `sudo a2enconf sbdms && sudo apache2ctl configtest && sudo systemctl reload apache2`:

   ```apache
   Alias /sbdms /var/www/SaaS-BookDeputManagmentSystem/public

   <Directory /var/www/SaaS-BookDeputManagmentSystem/public>
       Options -Indexes -MultiViews +FollowSymLinks
       AllowOverride None
       Require all granted

       RewriteEngine On
       RewriteBase /sbdms/
       RewriteCond %{HTTP:Authorization} .
       RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
       RewriteRule ^$ index.php [L]
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteCond %{REQUEST_URI} (.+)/$
       RewriteRule ^ %1 [L,R=301]
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteCond %{REQUEST_FILENAME} !-f
       RewriteRule ^ index.php [L]
   </Directory>

   <Directory /var/www/SaaS-BookDeputManagmentSystem>
       <FilesMatch "^\.">
           Require all denied
       </FilesMatch>
   </Directory>
   ```

5. **Scheduler:** a cron file of its own, `/etc/cron.d/sbdms`:

   ```cron
   * * * * * www-data cd /var/www/SaaS-BookDeputManagmentSystem && php artisan schedule:run >> /dev/null 2>&1
   ```

Updates are the same as section 11, with the `artisan` lines run as `www-data` and the three cache commands above in place of `optimize`.
