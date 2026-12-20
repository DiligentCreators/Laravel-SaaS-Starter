# DC SaaS Foundation

Reusable Laravel SaaS foundation for **Diligent Creators (Private) Limited**.

This repository is the starting point for future DC products. It currently provides authentication, team membership, and the application shell that later phases will extend with tenancy, billing, authorization, and platform administration.

## Stack

- PHP 8.3+
- Laravel 13
- Inertia.js 3 with React 19
- Laravel Fortify authentication, including two-factor authentication and passkeys
- Tailwind CSS 4 and shadcn/ui
- Pest, Pint, and PHPStan

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js 22 or newer
- MySQL, SQLite, or another Laravel-supported database

## Setup

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

On macOS or Linux, use `cp .env.example .env` instead of `copy`.

Configure `.env` before migrating. The example file defaults to MySQL.

## Local development

```bash
composer run dev
```

The application is served by Laravel Herd at the project URL. Queue workers are required for invitation emails when `QUEUE_CONNECTION` is not `sync`.

## Tests

```bash
php artisan test --compact
```

The full quality check is:

```bash
composer test
```

## Current capabilities

- Registration, login, email verification, and password reset
- Two-factor authentication and passkeys
- Personal teams, additional teams, invitations, and Owner/Admin/Member roles
- Profile, security, and appearance settings

## License

MIT License. Copyright Diligent Creators (Private) Limited.

See [LICENSE](LICENSE).
