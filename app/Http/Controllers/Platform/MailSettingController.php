<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Enums\MailDelivery as MailDeliveryMode;
use App\Enums\MailDriver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\SendTestMailRequest;
use App\Http\Requests\Platform\UpdateMailSettingRequest;
use App\Mail\ApplyMailSettings;
use App\Mail\MailSettings;
use App\Mail\TestMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MailSettingController extends Controller
{
    public function __construct(
        private MailSettings $mailSettings,
        private ApplyMailSettings $applyMailSettings,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Show the platform mail settings form.
     */
    public function edit(): Response
    {
        return Inertia::render('platform/mail/edit', [
            'settings' => $this->mailSettings->formState(),
            'mailers' => collect(MailDriver::cases())->map(fn (MailDriver $driver) => [
                'value' => $driver->value,
                'label' => $driver->label(),
            ])->values(),
            'deliveries' => collect(MailDeliveryMode::cases())->map(fn (MailDeliveryMode $delivery) => [
                'value' => $delivery->value,
                'label' => $delivery->label(),
            ])->values(),
        ]);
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
}
