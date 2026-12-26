<?php

namespace App\Http\Controllers\Settings;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateTeamMailSettingRequest;
use App\Mail\TeamMailSettings;
use App\Mail\TestMail;
use App\Mail\WorkspaceMailSender;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class TeamMailSettingController extends Controller
{
    public function __construct(
        private TeamMailSettings $teamMailSettings,
        private WorkspaceMailSender $workspaceMailSender,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Persist workspace mail settings for the current tenant.
     */
    public function update(UpdateTeamMailSettingRequest $request, Team $current_team): RedirectResponse
    {
        $settings = $this->teamMailSettings->save($current_team, $request->safe()->only([
            'use_platform_default',
            'mailer',
            'from_address',
            'from_name',
            'smtp_host',
            'smtp_port',
            'smtp_username',
            'smtp_password',
            'smtp_scheme',
            'postmark_token',
            'postmark_message_stream',
            'mailgun_domain',
            'mailgun_region',
            'mailgun_username',
            'mailgun_secret',
            'ses_key',
            'ses_secret',
            'ses_region',
        ]));

        $this->auditLogger->record(
            $request->user(),
            $current_team,
            'team.mail.settings.updated',
            $settings,
            [
                'use_platform_default' => $settings->use_platform_default,
                'mailer' => $settings->mailer?->value,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workspace mail settings saved.')]);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'mail']);
    }

    /**
     * Send a test email using this workspace's saved mail settings.
     */
    public function test(Request $request, Team $current_team): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'settings.edit'), 403);

        $validated = $request->validate([
            'recipient' => ['required', 'email', 'max:255'],
        ]);

        try {
            $this->workspaceMailSender->send($validated['recipient'], new TestMail, allowWorkspaceMailer: true);
        } catch (Throwable $exception) {
            report($exception);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('The test email could not be sent. Check the mail settings and logs.'),
            ]);

            return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'mail']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test email sent.')]);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'mail']);
    }
}
