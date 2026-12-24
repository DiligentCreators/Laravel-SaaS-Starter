<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UpdateWebPushSettingRequest;
use App\Notifications\TestWebPush;
use App\WebPush\ApplyWebPushSettings;
use App\WebPush\WebPushSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class WebPushSettingController extends Controller
{
    public function __construct(
        private WebPushSettings $webPushSettings,
        private ApplyWebPushSettings $applyWebPushSettings,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Show the platform Web Push settings form.
     */
    public function edit(): Response
    {
        return Inertia::render('platform/web-push/edit', [
            'settings' => $this->webPushSettings->formState(),
        ]);
    }

    /**
     * Update platform Web Push settings.
     */
    public function update(UpdateWebPushSettingRequest $request): RedirectResponse
    {
        $settings = $this->webPushSettings->save($request->safe()->only([
            'enabled',
            'vapid_public_key',
            'vapid_private_key',
            'vapid_subject',
        ]));

        $this->applyWebPushSettings->apply();

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.web_push.settings.updated',
            $settings,
            [
                'enabled' => $settings->enabled,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Web Push settings saved.')]);

        return to_route('platform.web-push.edit');
    }

    /**
     * Generate and store a VAPID key pair.
     */
    public function generateKeys(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isPlatformAdmin(), 403);

        try {
            $settings = $this->webPushSettings->generateKeys();
        } catch (Throwable $exception) {
            report($exception);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('VAPID keys could not be generated. Check the application logs.'),
            ]);

            return to_route('platform.web-push.edit');
        }

        $this->applyWebPushSettings->apply();

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.web_push.keys.generated',
            $settings,
            [
                'vapid_public_key' => $settings->vapid_public_key,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('VAPID keys generated.')]);

        return to_route('platform.web-push.edit');
    }

    /**
     * Send a test Web Push notification to the current platform admin.
     */
    public function test(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isPlatformAdmin(), 403);

        $this->applyWebPushSettings->apply();

        if (! $this->webPushSettings->isReady()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Web Push is disabled or VAPID keys are missing.'),
            ]);

            return to_route('platform.web-push.edit');
        }

        $user = $request->user();

        if ($user->pushSubscriptions()->doesntExist()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Subscribe this browser to Web Push before sending a test notification.'),
            ]);

            return to_route('platform.web-push.edit');
        }

        try {
            $user->notify(new TestWebPush);
        } catch (Throwable $exception) {
            report($exception);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('The test notification could not be sent. Check the Web Push settings and logs.'),
            ]);

            return to_route('platform.web-push.edit');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test notification sent.')]);

        return to_route('platform.web-push.edit');
    }
}
