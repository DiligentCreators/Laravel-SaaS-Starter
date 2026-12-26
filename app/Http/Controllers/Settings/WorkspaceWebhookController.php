<?php

namespace App\Http\Controllers\Settings;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreWorkspaceWebhookRequest;
use App\Http\Requests\Settings\UpdateWorkspaceWebhookRequest;
use App\Models\Team;
use App\Models\WorkspaceWebhook;
use App\Webhooks\WebhookDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class WorkspaceWebhookController extends Controller
{
    public function __construct(
        private AuditLogger $auditLogger,
        private WebhookDispatcher $dispatcher,
    ) {}

    /**
     * Store a workspace webhook and flash the signing secret once.
     */
    public function store(StoreWorkspaceWebhookRequest $request, Team $current_team): RedirectResponse
    {
        $secret = 'whsec_'.Str::lower(Str::random(40));

        $webhook = WorkspaceWebhook::query()->create([
            'team_id' => $current_team->id,
            'url' => $request->validated('url'),
            'description' => $request->validated('description'),
            'events' => array_values($request->validated('events')),
            'signing_secret' => $secret,
            'secret_last_four' => substr($secret, -4),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogger->record($request->user(), $current_team, 'team.webhook.created', $webhook, [
            'url' => $webhook->url,
            'events' => $webhook->events,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Webhook endpoint added.')]);
        $request->session()->flash('webhookSecret', $secret);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'integrations']);
    }

    /**
     * Update a workspace webhook that belongs to the current tenant.
     */
    public function update(UpdateWorkspaceWebhookRequest $request, Team $current_team, WorkspaceWebhook $webhook): RedirectResponse
    {
        $this->assertOwned($current_team, $webhook);

        $webhook->forceFill([
            'url' => $request->validated('url'),
            'description' => $request->validated('description'),
            'events' => array_values($request->validated('events')),
            'is_active' => $request->boolean('is_active', $webhook->is_active),
        ])->save();

        $this->auditLogger->record($request->user(), $current_team, 'team.webhook.updated', $webhook, [
            'url' => $webhook->url,
            'events' => $webhook->events,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Webhook endpoint saved.')]);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'integrations']);
    }

    /**
     * Rotate the signing secret and show it once.
     */
    public function rotate(Request $request, Team $current_team, WorkspaceWebhook $webhook): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'settings.edit'), 403);
        $this->assertOwned($current_team, $webhook);

        $secret = $webhook->rotateSecret();

        $this->auditLogger->record($request->user(), $current_team, 'team.webhook.secret.rotated', $webhook);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Signing secret rotated.')]);
        $request->session()->flash('webhookSecret', $secret);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'integrations']);
    }

    /**
     * Send a test delivery after re-validating the endpoint URL.
     */
    public function test(Request $request, Team $current_team, WorkspaceWebhook $webhook): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'settings.edit'), 403);
        $this->assertOwned($current_team, $webhook);

        $delivery = $this->dispatcher->sendTest($webhook);

        Inertia::flash('toast', [
            'type' => $delivery->status === 'delivered' ? 'success' : 'error',
            'message' => $delivery->status === 'delivered'
                ? __('Test delivery succeeded.')
                : __('Test delivery failed.'),
        ]);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'integrations']);
    }

    /**
     * Delete a workspace webhook that belongs to the current tenant.
     */
    public function destroy(Request $request, Team $current_team, WorkspaceWebhook $webhook): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'settings.edit'), 403);
        $this->assertOwned($current_team, $webhook);

        $this->auditLogger->record($request->user(), $current_team, 'team.webhook.deleted', $webhook, [
            'url' => $webhook->url,
        ]);

        $webhook->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Webhook endpoint deleted.')]);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'integrations']);
    }

    /**
     * Fail closed when a webhook is not owned by the current workspace.
     */
    private function assertOwned(Team $team, WorkspaceWebhook $webhook): void
    {
        abort_unless($webhook->team_id === $team->id, 404);
    }
}
