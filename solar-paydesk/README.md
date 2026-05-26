# Solar PayDesk

Solar PayDesk is the Laravel 11 version of the Sugs Lloyd Cash Approval Tracker. It replaces the original single-file `index.html` localStorage app with database persistence, Laravel authentication, Blade screens, static public assets, seed data, and export routes.

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Default seeded users are available for local development only:

- Admin: `ADMIN` / `admin123`
- Manager: `SL-001` / `ashish123`

## Production Build

Set production environment values in `.env`:

```bash
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true
```

Use a production database such as MySQL or PostgreSQL, then run:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Verification

```bash
composer test
php artisan route:list
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
