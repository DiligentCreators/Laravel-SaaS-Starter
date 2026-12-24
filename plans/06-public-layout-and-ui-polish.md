# Phase 6 — Shared public layout and UI/UX polish

**Status:** complete  
**Depends on:** Phase 5 approved and complete  
**Next phase after approval:** roadmap complete

## Goal

Give every public page a shared website layout, then do a full responsive and dark/light polish pass across Central Admin, Tenant App, and public pages.

Public pages must always render in the public layout for **both guests and logged-in users**. They must never render inside the dashboard sidebar shell.

## Current repository facts

- `/` renders `resources/js/pages/welcome.tsx`.
- `resources/js/app.tsx` returns `null` for `welcome`, so the page has no shared layout.
- The current welcome page is the default Laravel starter marketing page, with its own inline header.
- There are no `/privacy`, `/terms`, or `/contact` routes or pages.
- Auth pages use `AuthLayout`.
- Tenant pages use `AppLayout` / sidebar.
- Central pages use `PlatformLayout`.
- Logged-in users who open `/` currently stay on the unlayouted welcome page. That is correct only if the public layout is used. They must not be forced into the dashboard shell.

## In scope

### 1. Public layout

Create a reusable `PublicLayout` with:

- Responsive public header
- Public nav: Home, Privacy, Terms, Contact
- Auth-aware CTA buttons:
    - Guest: Log in, Register
    - Logged-in: Dashboard, and Platform if the user is a platform admin
- Footer with product name, legal links, and vendor line if it matches existing branding
- Dark/light support using the existing appearance system
- Mobile menu that works with keyboard and screen readers

Register the layout in `resources/js/app.tsx` for public page names, for example `welcome`, `privacy`, `terms`, and `contact`. Do not send those pages through `AppLayout` or `PlatformLayout`.

### 2. Public pages

| Route      | Page              | Notes                                                                                                                |
| ---------- | ----------------- | -------------------------------------------------------------------------------------------------------------------- |
| `/`        | Welcome / landing | Replace the default Laravel starter marketing copy with product-foundation copy. Keep login/register/dashboard CTAs. |
| `/privacy` | Privacy Policy    | Static public legal page.                                                                                            |
| `/terms`   | Terms of Service  | Static public legal page.                                                                                            |
| `/contact` | Contact           | Working form: validation, success state, mail or log handling.                                                       |

Contact form rules:

- Validate name, email, subject, and message.
- Throttle submissions.
- CSRF protected.
- If support mail is configured, send the message. Otherwise log it or store it in a way that does not require a tenant. Do not write `.env`.
- Guests and logged-in users can both submit.
- Show validation errors and a success confirmation.
- This is a public contact form, distinct from the authenticated tenant support module.

Legal copy can be starter-kit placeholder text, clearly suitable for a reusable foundation, and easy for a product team to replace. Do not invent jurisdiction-specific legal claims.

### 3. Layout tests

Add Pest + Inertia tests proving:

- `/`, `/privacy`, `/terms`, and `/contact` render for guests.
- The same routes render for authenticated tenant users and platform admins.
- The Inertia component is the public page, not a dashboard page.
- Authenticated visits still receive public-page props and are not redirected into `/{team}/dashboard` merely because the user is logged in.

If the test stack cannot assert the React layout function directly, assert the page component and add a frontend/layout convention test or documented `app.tsx` mapping, plus browser verification that the sidebar shell is absent.

### 4. UI/UX polish pass

After the public pages work, polish:

- Central Admin: overview, tenants, settings, audit, email logs
- Tenant App: dashboard, team management, billing, files, and other enabled modules
- Public pages and auth pages

Focus on:

- Desktop and mobile spacing, overflow, and tap targets
- Dark and light mode contrast
- Empty states, form errors, and button loading states
- Consistent headings, cards, and tables using existing shadcn components
- No regressions to Fortify 2FA/passkeys, Wayfinder links, or starter-kit settings screens

Do not redesign the product into a different visual system. Polish the current Tailwind 4 / shadcn kit.

## Out of scope

- New business modules
- Changing tenancy, billing, or mail architecture except where the contact form must send mail through existing settings
- Running `npm run build` unless explicitly requested

## Suggested files

| Area       | Likely files                                                       |
| ---------- | ------------------------------------------------------------------ |
| Layout     | `resources/js/layouts/public-layout.tsx`, header/footer components |
| Pages      | `welcome.tsx`, `privacy.tsx`, `terms.tsx`, `contact.tsx`           |
| Routes     | `routes/web.php` public GET routes and `POST /contact`             |
| Backend    | contact form request and controller                                |
| Layout map | `resources/js/app.tsx`                                             |
| Tests      | `tests/Feature/PublicPagesTest.php` or equivalent                  |

Public routes must be registered **before** the `{current_team}` prefix group so slugs such as `privacy` cannot be captured as a team. Re-check route order after adding the pages.

## Implementation steps

1. Add public routes and controllers/pages.
2. Build `PublicLayout` and wire it in `app.tsx`.
3. Update the landing page and add legal/contact pages.
4. Add Pest/Inertia tests for guest and authenticated access.
5. Polish Central, tenant, and public UI for desktop/mobile and dark/light.
6. Verify in a headed browser as a real user.
7. Run checks and security review.
8. Stop any servers started for this phase.
9. Update `plans/README.md`, report, and stop.

## Tests

- Guest can open all public pages.
- Authenticated user can open all public pages and still sees the public component.
- Contact form rejects invalid input.
- Contact form accepts valid input and records or sends the message.
- Contact form is throttled.
- `{current_team}` routes still resolve real team slugs and do not steal `/privacy`, `/terms`, or `/contact`.
- Existing dashboard, auth, and platform tests still pass.

## Browser verification

Headed browser, required:

- Logged out: open `/`, `/privacy`, `/terms`, `/contact` on desktop and mobile. Confirm public header/footer, no dashboard sidebar.
- Submit contact with empty fields and confirm validation errors.
- Submit a valid contact form and confirm success handling.
- Log in as a tenant owner and reopen the same public pages. Confirm the public layout remains and Dashboard CTA works.
- Log in as a platform admin and confirm public pages plus Platform CTA.
- Toggle dark/light mode on public, auth, tenant, and Central pages.
- Check a representative Central page and tenant page on desktop and mobile after polish.
- Check console and hydration errors.
- Confirm public pages never flash or settle into the sidebar shell.

## Security self-review

- Public pages do not leak tenant data, platform settings, or secrets.
- Contact form validates and throttles input, escapes output, and does not allow HTML injection in mail or logs.
- Contact mail uses existing runtime mail settings.
- Public routes are not captured by the tenant slug prefix.
- Logged-in public pages do not skip authorization on later dashboard links.
- CSRF remains enabled on the contact POST.

## Done when

- Public pages use `PublicLayout` for guests and logged-in users.
- Tests prove the public pages are not dashboard pages.
- Responsive and dark/light polish is verified in a headed browser.
- Required checks pass, security self-review is recorded, and started servers are stopped.
- `plans/README.md` marks Phase 6 complete.

## Completion notes

Completed on 2026-12-24.

- Added `PublicLayout` and mapped `welcome`, `privacy`, `terms`, and `contact` to it in `resources/js/app.tsx`. Public pages keep that layout for guests and signed-in users.
- Replaced the starter welcome copy, added placeholder privacy and terms pages, and added a public contact form.
- Contact submissions validate name, email, subject, and message, stay CSRF-protected, and are throttled to 5 per minute by IP. If a support address is configured, `MailDelivery` sends `ContactMessageMail`. Otherwise the message is logged. Mail HTML is escaped.
- Public routes are registered before the `{current_team}` prefix, so tenant slugs cannot capture `/privacy`, `/terms`, or `/contact`.
- Auth pages gained an appearance toggle. Dashboard overflow uses `overflow-x-clip`.
- Checks: `php artisan test` 388 passed / 1669 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: guests opened all public pages on desktop and mobile with the public header and footer and without the dashboard sidebar. Empty contact fields showed native required errors. An invalid email stayed on the form. A valid guest message and a signed-in Northwind owner message both showed the success toast and were logged because no support address is configured. Tenant owners saw Dashboard. Platform admins saw Dashboard and Platform. Dark and light mode worked on public, auth, tenant, and Central pages. Representative dashboard, billing, appearance, overview, and tenants screens were checked. No console or hydration errors appeared.
- Security self-review: public pages share only the existing product payload, contact input is validated and escaped, mail uses runtime mail settings, CSRF stays enabled, throttle is IP-based, and public routes stay outside the tenant slug prefix.
- Roadmap complete after this phase.
