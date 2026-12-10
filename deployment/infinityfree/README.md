# InfinityFree Deployment

InfinityFree runs shared hosting: no Docker, no shell access, and SQL is imported through phpMyAdmin. Use the InfinityFree-specific schema and configuration.

## 1. Create the database

In the InfinityFree control panel:

1. Create a MySQL database.
2. Note the host, database name, username, and password. They are usually prefixed, for example `if0_12345678_bus_reservation`.

## 2. Upload the files

Upload the project into `htdocs` (or a subfolder such as `htdocs/BCA-4TH-PROJECT-BUS-RESERVATION`).

Keep the same structure. Do not upload:

- `.env` containing real credentials
- `logs/*.log`
- `printable.pdf`, `OBRS_BCA_Project_Defense.pptx`, local test scripts

The root `.htaccess` protects internal directories even on shared hosting.

## 3. Import the correct schema

In phpMyAdmin, select the database and import:

```
database/infinityfree/schema.sql
```

Do **not** import `database/docker/schema.sql` on InfinityFree. It contains views, a stored procedure, and triggers, which InfinityFree may reject.

The InfinityFree schema contains only tables, indexes, foreign keys, and the seeded admin account. The app handles bookings with transactions and a unique active-seat key.

If the database already has old data, run the migration statements from `database/migrations/2026-12-09_seat_lock_key.sql` once through the phpMyAdmin SQL tab instead of importing a fresh schema.

## 4. Create the local configuration

Copy:

```
config/config.local.example.php  ->  config/config.local.php
```

Fill in the values:

```php
return [
    'APP_ENV' => 'production',
    'APP_DEBUG' => '0',

    'APP_BASE_URL' => 'https://your-subdomain.infinityfreeapp.com/your-folder',

    'DB_HOST' => 'sqlXXX.infinityfree.com',
    'DB_PORT' => '3306',
    'DB_NAME' => 'if0_XXXXXXXX_bus_reservation',
    'DB_USER' => 'if0_XXXXXXXX',
    'DB_PASS' => 'your-database-password',
    'DB_SOCKET' => '',
    'DB_CHARSET' => 'utf8mb4',

    'ESEWA_PRODUCT_CODE' => 'EPAYTEST',
    'ESEWA_SECRET_KEY' => 'your-esewa-secret-key',
    'ESEWA_PAYMENT_URL' => 'https://rc-epay.esewa.com.np/api/epay/main/v2/form',

    'LOG_DIR' => '',
];
```

`config/config.local.php` is ignored by Git and blocked from direct web access. Do not put real credentials in `config/config.local.example.php`.

`APP_BASE_URL` must be exact: use HTTPS if the site uses HTTPS and include the subfolder if the app is not at the domain root.

## 5. Check permissions

- Directories: `755`
- PHP/CSS/JS files: `644`
- `config/config.local.php`: `600` (or `640`) if the host permits it
- `logs/`: writable by PHP if the host permits it

If `logs/` is not writable, `config/env.php` falls back to the system temp directory for PHP logging.

## 6. Test

Open:

```
https://your-subdomain.infinityfreeapp.com/your-folder/
```

The root `index.php` redirects to `pages/public/home.php`.

Default seeded admin:

```
Email:    admin@bus.com
Password: Password@123
```

Change the password immediately after login.

## InfinityFree limitations handled by this codebase

- **No named locks**: if `GET_LOCK`/`RELEASE_LOCK` are unavailable, `algorithm/SeatReservationLock.php` degrades gracefully. Duplicate booking protection still relies on the database transaction, bus-row lock, and unique `seat_lock_key`.
- **No views/procedures/triggers**: the InfinityFree schema omits them. Seat counts are recalculated from confirmed reservations in PHP.
- **No shell**: database changes are made through phpMyAdmin; configuration is a PHP file.
- **Subdirectory installs**: `APP_BASE_URL` is explicit. If it is omitted, the app attempts to detect the subfolder.
- **eSewa callbacks**: the success/failure URLs are built from `APP_BASE_URL`, so they must be publicly reachable over the same scheme.

## Troubleshooting

- **Database connection error**: confirm the host/user/database names from the control panel and that the database has been created. Check PHP error logs if available.
- **Redirects go to `localhost`**: set `APP_BASE_URL` in `config/config.local.php`; this value wins over any `.env`.
- **403 on internal files**: this is intentional. `config/`, `logs/`, SQL files, dotfiles, and deployment folders are blocked by `.htaccess`.
- **eSewa signature/amount failure**: verify the secret key, product code, and that the callback is returned to the exact `APP_BASE_URL`.
- **Seat appears booked after cancellation**: on an old database, apply the migration so cancelled rows release the unique seat key.
