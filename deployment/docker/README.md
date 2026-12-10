# Docker Deployment

This guide runs the same PHP codebase with Docker Compose (PHP 8.3 + Apache + MySQL 8.4).

## Prerequisites

- Docker Engine with Docker Compose v2
- Internet access on the first build (the base image must be pulled)
- Port `8000` available on the host

## First-time setup

```bash
cp .env.example .env
```

Edit `.env` and set at least:

```env
DB_PASS=replace-with-a-strong-app-password
MYSQL_ROOT_PASSWORD=replace-with-a-strong-root-password
APP_BASE_URL=http://localhost:8000
```

`DB_USER` in `.env` is ignored by Compose, which uses `DOCKER_DB_USER` (default `bus_user`) so an existing local XAMPP `.env` with `DB_USER=root` does not break the stack. If you need a different app user, set `DOCKER_DB_USER`.

Start the stack:

```bash
docker compose up -d --build
```

Open <http://localhost:8000>.

Default seeded admin:

```
Email:    admin@bus.com
Password: Password@123
```

Change it after first login.

## What starts

- `app`: PHP 8.3 + Apache, built from `Dockerfile`, exposed on `8000`.
- `db`: MySQL 8.4. It is **not** exposed to the host.
- `db_data`: named volume for database files.
- `database/docker/schema.sql`: imported automatically only when the database volume is empty.

The Docker schema includes views, a stored procedure, and triggers for reporting/consistency. The PHP booking path does not depend on them: it uses transactions, a bus-row lock, and a unique active-seat key, then recalculates `available_seats` from confirmed reservations.

## Existing database / schema upgrade

If the volume already contains the old schema, either:

### A. Keep existing data (recommended)

Apply the migration once:

```bash
docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < database/migrations/2026-12-09_seat_lock_key.sql
```

For a volume created by an older compose file, the app user may not exist yet. If the command fails with access denied, create the user with your existing MySQL root password first, then rerun.

### B. Start fresh (destroys database data)

```bash
docker compose down -v
docker compose up -d --build
```

Back up anything important before using `-v`.

## Useful commands

```bash
docker compose logs -f app
docker compose logs -f db
docker compose ps
docker compose down
docker compose build --no-cache app
```

## eSewa

Set these in `.env`:

```env
ESEWA_PRODUCT_CODE=EPAYTEST
ESEWA_SECRET_KEY=your-secret
ESEWA_PAYMENT_URL=https://rc-epay.esewa.com.np/api/epay/main/v2/form
```

`APP_BASE_URL` must match the public URL exactly, because it is used for the eSewa success and failure callbacks. For a public deployment, put the app behind HTTPS and set `APP_BASE_URL=https://your-domain.example`.

## Security notes

- Never commit `.env`.
- `.htaccess`, the Apache vhost, and the Dockerfile block direct access to `config/`, `includes/`, `models/`, `database/`, `deployment/`, `logs/`, dotfiles, SQL files, and log files.
- The app container runs Apache as `www-data`; only `logs/` is group-writable.
- Do not publish the MySQL port unless you also secure it.

## Troubleshooting

- **Build fails resolving `php:8.3-apache`**: the daemon cannot reach Docker Hub. Check networking/DNS, or build on a machine with access. A legacy local build can use `DOCKER_BUILDKIT=0 docker build -t bus-reservation-app:local .` when the base image is already cached.
- **Database connection error**: confirm `db` is healthy (`docker compose ps`) and that the app credentials match the MySQL user created on first volume initialization.
- **500 error after changing code**: rebuild/restart the app image (`docker compose up -d --build app`); the image contains a copy of the code, not a bind mount.
- **Logs**: `logs/php_errors.log` inside the app container, or `docker compose logs app`.
