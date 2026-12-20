# Gee&Gee

Personal project built with PHP 8.4+, Laravel 13, Filament 5, and SQLite.

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan make:filament-user
php artisan serve
```

Open http://127.0.0.1:8000/admin and sign in with the user you created.
The local environment and SQLite database are excluded from Git.

## Development

```sh
composer run dev
```

## Checks

```sh
php artisan test
vendor/bin/pint --test
npm run build
```

Filament installation: https://filamentphp.com/docs/5.x/introduction/installation
