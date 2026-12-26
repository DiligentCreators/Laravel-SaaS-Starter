const LABELS: Record<string, string> = {
    'platform.product.settings.updated': 'Updated product settings',
    'platform.theme.updated': 'Updated the global theme',
    'platform.mail.settings.updated': 'Updated mail settings',
    'platform.billing.settings.updated': 'Updated billing settings',
    'platform.modules.updated': 'Updated the module catalog',
    'platform.web_push.settings.updated': 'Updated Web Push settings',
    'platform.web_push.keys.generated': 'Generated Web Push keys',
    'platform.central.prefix.updated': 'Updated the Central URL prefix',
    'platform.routing.mode.updated': 'Updated workspace routing mode',
    'platform.tenant.created': 'Created a workspace',
    'platform.tenant.status.updated': 'Updated workspace status',
    'platform.tenant.modules.updated': 'Updated workspace modules',
    'platform.impersonation.started': 'Started impersonation',
    'platform.impersonation.stopped': 'Stopped impersonation',
    'platform.branding.updated': 'Updated platform branding',
    'platform.branding.removed': 'Removed a platform brand asset',
    'platform.mail.override.updated': 'Updated workspace mail override',
    'team.settings.updated': 'Updated workspace settings',
    'team.mail.settings.updated': 'Updated workspace mail settings',
    'team.webhook.created': 'Added a webhook endpoint',
    'team.webhook.updated': 'Updated a webhook endpoint',
    'team.webhook.deleted': 'Deleted a webhook endpoint',
    'team.webhook.secret.rotated': 'Rotated a webhook signing secret',
    'team.theme.updated': 'Updated the workspace theme',
    'team.logo.updated': 'Updated the workspace logo',
    'team.logo.removed': 'Removed the workspace logo',
    'workspace.modules.updated': 'Updated workspace modules',
    'invitation.created': 'Invited a member',
    'invitation.resent': 'Resent an invitation',
    'role.created': 'Created a role',
    'role.updated': 'Updated a role',
    'role.duplicated': 'Duplicated a role',
    'role.deleted': 'Deleted a role',
    'role.permissions.updated': 'Updated role permissions',
    'member.suspended': 'Suspended a member',
    'file.uploaded': 'Uploaded a file',
    'file.deleted': 'Deleted a file',
    'branch.created': 'Created a branch',
    'support.requested': 'Sent a support request',
    'domain.created': 'Added a domain',
    'domain.verified': 'Verified a domain',
    'domain.deleted': 'Removed a domain',
};

function titleCase(value: string): string {
    return value
        .replace(/[-_]/g, ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

export function humanizeEventKey(action: string): string {
    const parts = action.split('.').filter(Boolean);

    if (parts.length === 0) {
        return 'Recorded an event';
    }

    const verb = parts[parts.length - 1] ?? 'updated';
    const subject = parts
        .slice(0, -1)
        .join(' ')
        .replace(/[-_]/g, ' ')
        .toLowerCase();

    const verbLabel =
        {
            created: 'Created',
            updated: 'Updated',
            deleted: 'Deleted',
            removed: 'Removed',
            started: 'Started',
            stopped: 'Stopped',
            resent: 'Resent',
        }[verb] ?? titleCase(verb);

    if (!subject) {
        return `${verbLabel} an event`;
    }

    return `${verbLabel} ${subject}`;
}

export function eventLabel(action: string, provided?: string | null): string {
    if (provided && provided !== action) {
        return provided;
    }

    return LABELS[action] ?? humanizeEventKey(action);
}
