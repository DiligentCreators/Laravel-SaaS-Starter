# Prompt: theme or branding change

Copy everything below into an agent chat.

```text
Change product branding or theme in this SaaS foundation.

Follow docs/project-conventions.md and the existing theme resolver.

Requirements:
- Central appearance stays the default at /platform/appearance (or the configured Central prefix).
- Workspace overrides remain optional and must respect allow_workspace_theme_override.
- Use ThemeResolver, existing CSS tokens, and WCAG-safe foreground contrast.
- Do not hard-code a second palette in page components.
- Keep runtime theme CSS in the document head to avoid a flash of unthemed UI.
- Keep secrets and unrelated product settings unchanged.
- Add or update Pest coverage for Central save, workspace override, and a disallowed override.

Do not commit unless I ask.
Do not run npm run build unless I ask.
Run php artisan test --compact --filter=Theme and npx tsc --noEmit.
```
