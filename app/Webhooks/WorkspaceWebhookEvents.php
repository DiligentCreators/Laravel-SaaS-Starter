<?php

namespace App\Webhooks;

class WorkspaceWebhookEvents
{
    /**
     * Events a workspace may subscribe to.
     *
     * @return list<array{value: string, label: string}>
     */
    public function options(): array
    {
        return [
            ['value' => 'team.settings.updated', 'label' => 'Workspace settings updated'],
            ['value' => 'team.theme.updated', 'label' => 'Workspace theme updated'],
            ['value' => 'invitation.created', 'label' => 'Member invited'],
            ['value' => 'role.permissions.updated', 'label' => 'Role permissions updated'],
            ['value' => 'workspace.modules.updated', 'label' => 'Workspace modules updated'],
            ['value' => 'webhook.test', 'label' => 'Test delivery'],
        ];
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(fn (array $event) => $event['value'], $this->options());
    }
}
