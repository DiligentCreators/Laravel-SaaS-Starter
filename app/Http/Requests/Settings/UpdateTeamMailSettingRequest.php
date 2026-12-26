<?php

namespace App\Http\Requests\Settings;

use App\Enums\MailDriver;
use App\Mail\SmtpHostGuard;
use App\Mail\TeamMailSettings;
use App\Models\Team;
use App\Models\TeamMailSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTeamMailSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $team = $this->route('current_team');

        return $team instanceof Team
            && ($this->user()?->hasWorkspacePermission($team, 'settings.edit') ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $custom = ! $this->boolean('use_platform_default');

        return [
            'use_platform_default' => ['required', 'boolean'],
            'mailer' => [$custom ? 'required' : 'nullable', 'string', Rule::enum(MailDriver::class)],
            'from_address' => [$custom ? 'required' : 'nullable', 'email', 'max:255'],
            'from_name' => [$custom ? 'required' : 'nullable', 'string', 'max:255'],
            'smtp_host' => ['nullable', 'required_if:mailer,'.MailDriver::Smtp->value, 'string', 'max:255'],
            'smtp_port' => ['nullable', 'required_if:mailer,'.MailDriver::Smtp->value, 'integer', Rule::in(SmtpHostGuard::ALLOWED_PORTS)],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_scheme' => ['nullable', 'string', Rule::in(['smtp', 'smtps'])],
            'postmark_token' => ['nullable', 'string', 'max:255'],
            'postmark_message_stream' => ['nullable', 'string', 'max:255'],
            'mailgun_domain' => ['nullable', 'required_if:mailer,'.MailDriver::Mailgun->value, 'string', 'max:255'],
            'mailgun_region' => ['nullable', 'required_if:mailer,'.MailDriver::Mailgun->value, 'string', Rule::in(['us', 'eu'])],
            'mailgun_username' => ['nullable', 'required_if:mailer,'.MailDriver::Mailgun->value, 'string', 'max:255'],
            'mailgun_secret' => ['nullable', 'string', 'max:255'],
            'ses_key' => ['nullable', 'string', 'max:255'],
            'ses_secret' => ['nullable', 'string', 'max:255'],
            'ses_region' => ['nullable', 'required_if:mailer,'.MailDriver::Ses->value, 'string', 'max:32'],
        ];
    }

    /**
     * Prepare booleans before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'use_platform_default' => $this->boolean('use_platform_default'),
        ]);
    }

    /**
     * Ensure provider secrets exist before a custom driver can send mail.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('use_platform_default')) {
                    return;
                }

                if (! app(TeamMailSettings::class)->overridesAllowed()) {
                    $validator->errors()->add('use_platform_default', 'Workspace mail overrides are disabled by the platform.');

                    return;
                }

                $team = $this->route('current_team');
                $settings = $team instanceof Team ? app(TeamMailSettings::class)->current($team) : null;
                $mailer = $this->string('mailer')->toString();

                if ($mailer === MailDriver::Smtp->value) {
                    $reason = app(SmtpHostGuard::class)->reason(
                        $this->input('smtp_host'),
                        $this->input('smtp_port'),
                    );

                    if ($reason !== null) {
                        $validator->errors()->add('smtp_host', $reason);
                    }

                    $hostChanged = $settings instanceof TeamMailSetting
                        && filled($settings->smtp_host)
                        && strcasecmp((string) $settings->smtp_host, $this->string('smtp_host')->toString()) !== 0;

                    if ($hostChanged && ! filled($this->input('smtp_password'))) {
                        $validator->errors()->add('smtp_password', 'Enter the SMTP password for the new host.');
                    }
                }

                if ($mailer === MailDriver::Postmark->value
                    && ! filled($this->input('postmark_token'))
                    && ! filled($settings?->postmark_token)) {
                    $validator->errors()->add('postmark_token', 'Enter the Postmark server token.');
                }

                if ($mailer === MailDriver::Mailgun->value
                    && ! filled($this->input('mailgun_secret'))
                    && ! filled($settings?->mailgun_secret)) {
                    $validator->errors()->add('mailgun_secret', 'Enter the Mailgun SMTP password.');
                }

                if ($mailer === MailDriver::Ses->value
                    && ! filled($this->input('ses_key'))
                    && ! filled($settings?->ses_key)) {
                    $validator->errors()->add('ses_key', 'Enter the Amazon SES access key ID.');
                }

                if ($mailer === MailDriver::Ses->value
                    && ! filled($this->input('ses_secret'))
                    && ! filled($settings?->ses_secret)) {
                    $validator->errors()->add('ses_secret', 'Enter the Amazon SES secret access key.');
                }
            },
        ];
    }
}
