<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\SendTestMailRequest;
use App\Http\Requests\Platform\UpdateMailSettingRequest;
use App\Mail\ApplyMailSettings;
use App\Mail\MailSettings;
use App\Mail\TestMail;
use App\Product\ApplyProductSettings;
use App\Product\ProductSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Throwable;

class MailSettingController extends Controller
{
    public function __construct(
        private MailSettings $mailSettings,
        private ApplyMailSettings $applyMailSettings,
        private AuditLogger $auditLogger,
        private ProductSettings $productSettings,
        private ApplyProductSettings $applyProductSettings,
    ) {}

    /**
     * Show the platform mail settings form.
     */
    public function edit(): RedirectResponse
    {
        return to_route('platform.settings', ['tab' => 'mail']);
    }

    /**
     * Update platform mail settings.
     */
    public function update(UpdateMailSettingRequest $request): RedirectResponse
    {
        $settings = $this->mailSettings->save($request->safe()->only([
            'mailer',
            'delivery',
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

        $this->applyMailSettings->apply();

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.mail.settings.updated',
            $settings,
            [
                'mailer' => $settings->mailer->value,
                'delivery' => $settings->delivery->value,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Mail settings saved.')]);

        return to_route('platform.mail.edit');
    }

    /**
     * Send a test email with the current mail settings.
     */
    public function test(SendTestMailRequest $request): RedirectResponse
    {
        $this->applyMailSettings->apply();

        try {
            Mail::to($request->validated('recipient'))->send(new TestMail);
        } catch (Throwable $exception) {
            report($exception);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('The test email could not be sent. Check the mail settings and logs.'),
            ]);

            return to_route('platform.mail.edit');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test email sent.')]);

        return to_route('platform.mail.edit');
    }

    /**
     * Allow or deny per-workspace mail provider overrides.
     */
    public function updateOverride(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isPlatformAdmin(), 404);

        $settings = $this->productSettings->current() ?? $this->productSettings->save([
            'product_name' => (string) config('product.name'),
            'identification' => (string) config('product.identification'),
            'central_domain' => (string) config('product.central_domain'),
            'domain_verification_prefix' => (string) config('product.domains.verification_prefix'),
            'modules' => $this->productSettings->normalizedModules(null),
            'sms_driver' => 'log',
            'cashier_currency' => (string) config('cashier.currency', 'usd'),
            'demo_enabled' => (bool) config('demo.enabled', false),
        ]);

        $settings->forceFill([
            'allow_workspace_mail_override' => $request->boolean('allow_workspace_mail_override'),
        ])->save();

        $this->applyProductSettings->apply();

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.mail.override.updated',
            $settings,
            ['allow_workspace_mail_override' => $settings->allow_workspace_mail_override],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workspace mail override saved.')]);

        return to_route('platform.settings', ['tab' => 'mail']);
    }
}
