# Prompt: new SaaS from this boilerplate

Copy everything below into a new agent chat.

```text
You are working in a Laravel SaaS foundation repository based on DC SaaS Foundation.

Goal: turn this copy into a new product without rewriting the foundation.

Follow docs/project-conventions.md, docs/creating-a-saas.md, and docs/tenancy.md.

Rules:
- Keep Fortify 2FA/passkeys, Wayfinder, Inertia, Tailwind 4, shadcn/Radix, and Teams.
- Keep single-database tenancy, BelongsToTenant, fail-closed TenantScope, and tenant isolation tests.
- Platform admins need no workspace. Central never shows the workspace switcher.
- Configure mail, Stripe, modules, and integrations from Central after migrate. .env is fallback only. Secrets stay write-only.
- Keep Central vs tenant email log isolation.
- Keep route names stable. Redirect old URLs if a path moves.
- Do not commit unless I ask.
- Do not run npm run build unless I ask.

Do this:
1. Set product identity for {PRODUCT_NAME}.
2. Choose tenant routing mode and Central prefix if needed.
3. Enable only the modules this product needs.
4. Add product-specific modules with php artisan make:saas-module and docs/module-blueprint.md.
5. Run php artisan test --compact, npx tsc --noEmit, vendor/bin/pint --test, vendor/bin/phpstan analyse, and npm run check.

Return: files changed, modules enabled, checks, and remaining product work.
```
