# Prompt: permission-protected page

Copy everything below into an agent chat. Replace the placeholders.

```text
Add a permission-protected Inertia page for {feature}.

Follow docs/project-conventions.md and .cursor/rules/frontend-ui.mdc.

Requirements:
- Tenant page unless I said this is a Central page.
- Named route kept stable. If you move a URL, redirect the old path.
- If this belongs to a module, protect it with module:{key}.
- Authorize on the server with hasWorkspacePermission or a policy for {permission}.
- Hide navigation and actions with usePermissions().
- Use existing layouts, Heading, shadcn components, and Wayfinder helpers.
- Validate writes with a Form Request.
- Keep tenant-owned queries on BelongsToTenant. Do not bypass TenantScope.
- Add Pest tests for guest redirect, missing permission 403, success, and tenant isolation where a record id is involved.

Do not commit unless I ask.
Run the affected Pest tests and npx tsc --noEmit.
```
