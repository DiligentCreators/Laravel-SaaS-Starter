# Contributing

Thank you for helping improve this Laravel SaaS starter kit.

## Requirements

- PHP 8.3 or newer. CI runs on PHP 8.5.
- Composer
- Node.js 22 or newer
- MySQL, SQLite, or another Laravel-supported database

## Local setup

1. Copy the repository.
2. Copy `.env.example` to `.env`.
3. Set `APP_NAME`, `APP_URL`, and the database credentials.
4. Install dependencies, generate the application key, and migrate:

```bash
composer install
php artisan key:generate
php artisan migrate
npm install
```

On Windows, copy the example file with `copy .env.example .env`. On macOS or Linux, use `cp .env.example .env`.

5. Create a user, then grant platform access:

```bash
php artisan platform-admin:grant {email}
```

6. Sign in and configure mail, Stripe, modules, and other integrations from `/platform/mail` and `/platform/product`. Do not treat `.env` as the normal path for those values. See [docs/configuration.md](docs/configuration.md) and [docs/runtime-settings.md](docs/runtime-settings.md).

The application is served by Laravel Herd at the project URL. For local asset work, run `composer run dev` or `npm run dev`.

## Coding standards

- Keep the official Laravel React starter kit patterns intact: Fortify authentication, two-factor authentication, passkeys, teams, Wayfinder, Inertia, Tailwind CSS, and shadcn/ui.
- Follow the existing directory structure and sibling files.
- Use Form Requests for validation and policies or gates for authorization.
- Keep tenant-owned models on `BelongsToTenant`. Do not bypass `TenantScope` without a reviewed identity or platform reason.
- Keep secrets write-only in the UI. Never return decrypted secrets to the frontend.
- Never commit `.env`, application keys, provider secrets, or local database files.
- Never add code that rewrites `.env` from a web request.
- Write code, comments, tests, and documentation in English.

## Checks

Run these before opening a pull request:

```bash
php artisan test
npx tsc --noEmit
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
npm run check
```

`composer test` runs Pint, PHPStan, and the Pest suite. `composer ci:check` also runs the frontend check and TypeScript.

Add or update Pest tests when behavior changes. Prefer feature tests and factories.

## Pull requests

- Work on a branch. Do not commit directly to `main`.
- Keep each pull request focused.
- Describe the change, the test plan, and any security impact.
- Do not include generated local files, secrets, or unrelated formatting churn.

## Security reports

Do not open a public issue for a vulnerability. Follow [SECURITY.md](SECURITY.md).
