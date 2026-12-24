# RepairStub

RepairStub is a self-hosted job tracker for shops that repair phones, computers and appliances. You take a device in, print a receipt with a QR code, and your customer uses it to see where the job stands and to accept or decline the price.

[Türkçe](README.tr.md)

Laravel and SQLite, server-rendered pages, no JavaScript, no build step. English and Turkish.

![The board: open jobs in one column per stage](docs/screenshots/board.png)

| | |
|---|---|
| ![One job with its status, customer, price and history](docs/screenshots/job.png) | ![The customer's tracking page on a phone](docs/screenshots/track-phone.png) |
| ![The printed receipt with a customer copy, a shop copy and QR codes](docs/screenshots/receipt.png) | ![The tracking page in Turkish on a phone](docs/screenshots/track-phone-tr.png) |

## Features

- A board of open jobs by stage, with late jobs and devices waiting to be picked up pointed out.
- One search box: job number, tracking code, customer name, phone, make, model, serial number.
- Customers, their devices and each device's repair history.
- Parts and labour lines, photos of the device, notes for the shop and notes for the customer.
- A printed receipt on A4 or 80 mm paper, with a customer copy, a shop copy and a QR code.
- A tracking page for the customer, with price approval.
- A WhatsApp button that opens a ready-made message for the job's status. You press send yourself.
- Owner and technician accounts.
- Panel, tracking page and receipt in English and Turkish.

## Try it

You need PHP 8.3 or newer with Composer, the `gd` (with JPEG, PNG and WebP), `exif`, `mbstring` and `pdo_sqlite` extensions, and the other extensions Laravel asks for.

```bash
git clone https://github.com/enezmeric/repairstub.git
cd repairstub
composer setup
php artisan serve --port=8102
```

`composer setup` ends by printing the address, the user (`admin`) and a random password. Open <http://localhost:8102/admin/login> and sign in with them. The password is shown only that once; if you lose it, run `php artisan app:admin` to create your own owner. The install also loads a made-up shop with customers and jobs.

This trial login is accepted only while `APP_ENV=local`, `APP_URL` is a local address and the request comes from the computer that runs the app without forwarding headers. A proxy or port forward on that computer that adds no such header looks the same to the app, so before others can reach it, set your own email and password under **Account** or with `php artisan app:admin`.

### Start empty, without the demo shop

```bash
composer install
cp .env.example .env
php artisan app:install --no-demo
```

To create the first owner without being asked, set `ADMIN_EMAIL` and `ADMIN_PASSWORD` (at least 10 characters) in `.env` before installing, then remove those lines. There is no command that removes demo content, so install a real shop on an empty database.

## A job from start to finish

1. **New job**: find or add the customer and the device, write down the fault, accessories, lock code, promised day and photos.
2. **Print the receipt.** The customer keeps one copy, the other stays with the device.
3. The customer scans the QR code, or types the code on the tracking page.
4. Move the job between statuses as you work. The WhatsApp button has the message for the current one.
5. Enter a price and choose **ask the customer**. The job waits for approval; accepting moves it to repair, declining sends it back to inspection. If you change the price, or the parts and labour while the customer is being asked, an answer to the page as it was no longer counts. An edit form left open while the price changed saves nothing and says so.
6. Mark it ready, then handed over. The lock code is deleted, and the tracking code stops working after the number of days you choose (90 by default).

The app sends nothing on its own: you will see the customer's answer on the board.

## What you can change in the panel

Owners can set, without touching code:

- **Shop**: name, phone, address, currency for new jobs (TRY, USD, EUR, GBP; a job keeps the one it was opened in), country code for WhatsApp, how long codes keep working.
- **Look**: logo and brand colour.
- **Receipt**: paper size, header, footer, terms.
- **Languages**: which are on, and which visitors start in.
- **Texts**: the title and messages of the tracking page.
- **Statuses**: names, colours, order, what the customer reads and the WhatsApp message (`{customer}`, `{device}`, `{code}`, `{link}`, `{price}`, `{shop}`). Each status belongs to one of eight fixed stages.
- **Users**: owners and technicians. Settings, statuses, users and deleting jobs, customers or devices are for owners.

## Privacy and security

- The tracking page shows the job: device make and model, status, price, expected day, the public note and the public history. It does not show the customer's name or phone, the serial number, the lock code, internal notes, photos or the technician.
- Anyone who has the code can see that page and answer the price question. Treat the receipt like a claim ticket. Do not write private things in notes marked for the customer.
- Codes are random, 10 characters. After 60 wrong codes in 10 minutes an IP address (for IPv6, a /64 network) is turned away until the window ends, with a right code too; while wrong codes pour in from everywhere the number drops to 20. People behind one shared address share that count.
- Lock codes are stored encrypted, never printed, never put back into a form, and deleted when the job is handed over or cancelled. Sessions are encrypted as well.
- Device photos are re-encoded as JPEG (which removes EXIF data such as location), kept outside the web root and shown only to signed-in users. The logo is re-encoded too.
- A Content Security Policy limits pages to their own files. Fonts are served by the app; there is no analytics or other third-party request. Clicking the WhatsApp button opens `wa.me` with the customer's number and the message.
- Sign-in attempts are rate limited. Changing a password signs that person out on other devices (with the default `SESSION_DRIVER=database`).

## Going live

Set these in `.env`:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://repairs.example.com
SESSION_SECURE_COOKIE=true
# If a reverse proxy or tunnel sits in front, its address:
TRUSTED_PROXIES=127.0.0.1
APP_TIMEZONE=Europe/Istanbul
```

```bash
composer install --no-dev --optimize-autoloader
php artisan app:install --no-demo
```

- **HTTPS**: use it. Sign-in details and tracking codes travel over the connection.
- **Document root**: point the web server at `public/`, never at the project folder.
- **Write access**: the web server user must be able to write to `storage/`, `bootstrap/cache/` and `database/` (SQLite writes next to the database file).
- **Reverse proxy**: set `TRUSTED_PROXIES`. Without it every visitor has the proxy's address, so one person typing wrong codes can get everyone turned away, and HTTPS may go unnoticed. The panel warns the owner when it notices this.
- **Upload limits**: PHP's default of 2 MB is too small for phone photos. Set `upload_max_filesize = 8M` and `post_max_size = 70M` (PHP-FPM reads `public/.user.ini`), and `client_max_body_size 70m;` in nginx.
- **Address on receipts**: with `APP_ENV=production` the QR code and the WhatsApp link are built from `APP_URL`, so set it to your public address. On a local copy they use the address you opened the panel with.
- **Cron** (recommended): once a day it removes expired sessions and cache rows. No queue worker is needed.

```cron
* * * * * cd /var/www/repairstub && php artisan schedule:run >> /dev/null 2>&1
```

A minimal nginx site, to be completed with your certificate:

```nginx
server {
    listen 443 ssl;
    server_name repairs.example.com;
    root /var/www/repairstub/public;
    index index.php;
    client_max_body_size 70m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

### Backups

Back up all of these, together:

- `database/database.sqlite` (copy it with `sqlite3 database/database.sqlite ".backup backup.sqlite"` while the app runs)
- `storage/app/private/` (device photos)
- `storage/app/public/` (logo)
- `.env`, above all `APP_KEY`: without it stored lock codes cannot be read and have to be entered again

## Updating

Back up first.

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan up
```

## Adding a language

This takes some code:

1. Add it to `locales` in `config/shop.php`, with its name and the address of the tracking page.
2. Copy `lang/en/` to `lang/xx/` and translate `admin.php` and `public.php`; add `auth.php` and `validation.php` (see `lang/tr/`).
3. Add a `language_xx` label under `settings` in every `admin.php`.
4. Add the texts to `database/statuses.php` for new installs. In a running shop, fill them in under Statuses.
5. Numbers and amounts are formatted the English way for any language other than Turkish; see `app/Support/Money.php` if yours differs.

## Known limitations

- No paid SMS or WhatsApp API, and no email or push notifications.
- No invoicing, accounting, payments or stock keeping.
- One shop per installation.
- HEIC photos are not accepted; use JPEG, PNG or WebP (up to 8 per job, 8 MB and 25 megapixels each).
- No password reset by email: an owner sets a new one, or run `php artisan app:admin`.
- No import or export screens.
- With a session driver other than `database`, changing a password does not sign out other devices.
- Developed and tested with SQLite only.
- Receipt printing and QR scanning have not yet been tried with a real printer and phone.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). AI coding agents should read [AGENTS.md](AGENTS.md). To report a vulnerability see [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE). The bundled fonts, Archivo and Spline Sans Mono, are under the SIL Open Font License; see `public/fonts/`.
