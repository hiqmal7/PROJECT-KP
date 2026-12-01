<laravel-boost-guidelines>
# Laravel Application

Stock Laravel 13 skeleton (PHP ^8.3, `laravel/framework` ^13.17). No domain code yet: only the default `User` model, the three stock migrations, and the `welcome` Blade view. `routes/web.php` is the single default route.

## Setup

Verify PHP and Composer:

```sh
php -v
composer -V
```

Laravel Boost is not installed yet. Before making application changes from the application root:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces this bootstrap block with generated guidance. After installation, re-read `AGENTS.md` and continue.
</laravel-boost-guidelines>

## Commands

- Dev server: `composer run dev` (runs `php artisan dev` — Laravel 13's combined Vite + Artisan + Pail server). Needs `npm install` done first.
- Build assets: `npm run build` (prod) / `npm run dev` (Vite watch).
- Tests: `composer test` (clears config, then `php artisan test`). Single test: `php artisan test --filter=Name`.
- Code style: `vendor/bin/pint` (no custom `pint.json`, defaults apply).

## Gotchas

- `.env` is configured for **MySQL** (`DB_CONNECTION=mysql`, `DB_DATABASE=Project_kp`), but `.env.example` and PHPUnit both default to **SQLite**. `database/database.sqlite` exists. If no MySQL server is reachable, switch `.env` to `DB_CONNECTION=sqlite` before `php artisan migrate`. Tests always run on in-memory SQLite regardless.
- Frontend is plain Blade + Tailwind CSS 4 (`@tailwindcss/vite`) + Vite 8. No JS framework installed — don't reach for React/Vue/Alpine.
- `laravel/pao` is a required dev dependency that reformats PHPUnit/Pest output for AI agents. Keep it; do not interpret its log-formatted test output as app code.
- `@fonts` blade directive in views requires the bunny font loader wired in `vite.config.js`; the fallback inline Tailwind stylesheet only renders when `public/build/manifest.json` is absent (i.e., before `npm run build`).