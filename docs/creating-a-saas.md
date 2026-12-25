# Creating a new SaaS from this foundation

Use this repository as the shared starting point. Keep the foundation intact, then enable only the options the new product needs.

Configuration after migrate is UI-first. `.env` is fallback only. See [configuration.md](configuration.md) and [runtime-settings.md](runtime-settings.md).

## 1. Create the application

1. Copy the repository into the new product.
2. Copy `.env.example` to `.env`.
3. Set `APP_NAME`, `APP_URL`, and the database credentials.
4. Run `php artisan key:generate`, `php artisan migrate`, and install frontend dependencies.
5. Register the first user, then grant platform access:

```bash
php artisan platform-admin:grant {email}
```

6. Sign in and finish product setup from Central `/platform`.
7. Leave the demo catalog disabled unless you need it. Demo emails, passwords, roles, and tenant URLs are listed in the README. Central and tenant users sign in on the same `/login` screen.

Do not put Stripe, mail, module, Socialite, or Reverb credentials in `.env` as the normal setup path.

## 2. Choose tenant URLs

Open `/platform/product` and leave identification on `path` unless the product needs host-based tenants.

- `path`: `/{team-slug}/dashboard`
- `subdomain`: `{team-slug}.{central-domain}` can resolve the tenant
- `custom`: verified customer hostnames can resolve the tenant

Enable the domains module when the product is ready to manage domains. Path URLs continue to work in every mode.

Read [tenancy.md](tenancy.md) before adding tenant-owned tables.

## 3. Choose modules

Keep the existing foundation modules enabled unless the product does not need them.

Turn these on from `/platform/product` only when required:

- Domains
- Social identity
- Support
- SMS
- Realtime

A disabled optional module stays in the codebase and can be enabled later without rebuilding the foundation. After a module is enabled globally, Central can still turn it off for one tenant. See [modules.md](modules.md) and [module-blueprint.md](module-blueprint.md). To add a product module, run `php artisan make:saas-module {Name}` and complete the printed registration steps. Agent prompt templates live in [prompts/](prompts/).

## 4. Configure integrations

Sign in as a platform administrator and use the Central UI:

- `/platform/mail`: driver, Postmark, Mailgun, SMTP, from address, and queue or request delivery
- `/platform/product`: Stripe keys, Socialite credentials, support address, SMS, Reverb, modules, and the demo flag
- `/platform/web-push`: Web Push enablement, VAPID keys, and a test notification

Keep SMS on the log driver until the product chooses a provider. Keep broadcasting on `log` until realtime is enabled.

Saved settings override `.env`. Blank secret fields keep the stored secret. Secrets never come back to the browser. Generate VAPID keys from `/platform/web-push`; do not write them to `.env` from the UI.

## 5. Add product-specific work

Build product features on top of teams, tenancy, billing, and the enabled modules. Do not rewrite historical migrations. Add new migrations for new product tables.

Keep `BelongsToTenant` on tenant-owned models. Do not bypass `TenantScope` except for reviewed identity queries.

## 6. Check the result

Run `php artisan test` and `composer test` before shipping the new SaaS.
