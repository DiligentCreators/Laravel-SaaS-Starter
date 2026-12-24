# Security Policy

## Supported versions

Security fixes are applied to the `main` branch of this repository.

| Branch         | Supported |
| -------------- | --------- |
| `main`         | Yes       |
| Other branches | No        |

## Reporting a vulnerability

Report security issues privately. Do **not** open a public GitHub issue, discussion, or pull request for a vulnerability.

Use GitHub private vulnerability reporting:

[https://github.com/DiligentCreators/Laravel-SaaS-Starter/security/advisories/new](https://github.com/DiligentCreators/Laravel-SaaS-Starter/security/advisories/new)

Include:

- A short description of the issue
- The affected area, such as tenancy, platform access, mail, or billing
- Steps to reproduce
- The impact you observed
- Any suggested fix, if you have one

Please give maintainers a reasonable amount of time to investigate before any public disclosure.

## In scope

Reports are especially useful for:

- Tenant isolation failures, including missing or bypassed `TenantScope` constraints
- Fail-closed tenant context problems on HTTP requests or queued jobs
- Platform authorization bypasses
- Impersonation issues
- Secret handling, including encrypted settings, write-only UI fields, or leaked credentials
- Mail delivery or email-log exposure
- Stripe webhook signature verification
- Web Push subscription ownership or VAPID private key exposure
- Authentication, session, two-factor, or passkey issues
- Mass assignment, CSRF, or XSS in application forms

## Out of scope

- Social engineering
- Denial of service against this application or a third-party provider
- Reports that require physical access to a maintainer machine
- Vulnerabilities in third-party services that this starter kit does not control
- Missing security headers on a local development server with debug enabled

## Handling secrets

- Do not include live credentials, session cookies, or `.env` contents in a report.
- Platform settings secrets are encrypted at rest and must remain write-only in the UI.
- The application must not rewrite `.env` from a web request.
