<?php

namespace App\Http\Requests\Platform;

use App\Enums\MailDelivery;
use App\Enums\MailDriver;
use App\Mail\MailSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMailSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPlatformAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mailer' => ['required', 'string', Rule::enum(MailDriver::class)],
            'delivery' => ['required', 'string', Rule::enum(MailDelivery::class)],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'smtp_host' => ['nullable', 'required_if:mailer,'.MailDriver::Smtp->value, 'string', 'max:255'],
            'smtp_port' => ['nullable', 'required_if:mailer,'.MailDriver::Smtp->value, 'integer', 'min:1', 'max:65535'],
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
            'ses_region' => ['nullable', 'required_if:mailer,'.MailDriver::Ses->value, 'string', 'max:32', 'regex:/^[a-z]{2}-[a-z0-9-]+-\d$/'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mailer.required' => 'Choose a mail driver.',
            'mailer.enum' => 'Choose a supported mail driver.',
            'delivery.required' => 'Choose whether mail is queued or sent on request.',
            'delivery.enum' => 'Choose whether mail is queued or sent on request.',
            'from_address.required' => 'Enter the from email address.',
            'from_address.email' => 'Enter a valid from email address.',
            'from_name.required' => 'Enter the from name.',
            'smtp_host.required_if' => 'Enter the SMTP host.',
            'smtp_port.required_if' => 'Enter the SMTP port.',
            'mailgun_domain.required_if' => 'Enter the Mailgun domain.',
            'mailgun_region.required_if' => 'Choose the Mailgun region.',
            'mailgun_username.required_if' => 'Enter the Mailgun SMTP username.',
            'ses_region.required_if' => 'Enter the Amazon SES region.',
            'ses_region.regex' => 'Enter a valid Amazon SES region, such as us-east-1.',
        ];
    }

    /**
     * Ensure provider secrets exist before the selected driver can send mail.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $settings = app(MailSettings::class)->current();
                $mailer = $this->string('mailer')->toString();

                if ($mailer === MailDriver::Postmark->value
                    && ! filled($this->input('postmark_token'))
                    && ! filled($settings?->postmark_token)
                    && ! filled(config('services.postmark.key'))) {
                    $validator->errors()->add('postmark_token', 'Enter the Postmark server token.');
                }

                if ($mailer === MailDriver::Mailgun->value
                    && ! filled($this->input('mailgun_secret'))
                    && ! filled($settings?->mailgun_secret)
                    && ! filled(config('services.mailgun.secret'))) {
                    $validator->errors()->add('mailgun_secret', 'Enter the Mailgun SMTP password.');
                }

                if ($mailer === MailDriver::Ses->value
                    && ! filled($this->input('ses_key'))
                    && ! filled($settings?->ses_key)
                    && ! filled(config('services.ses.key'))) {
                    $validator->errors()->add('ses_key', 'Enter the Amazon SES access key ID.');
                }

                if ($mailer === MailDriver::Ses->value
                    && ! filled($this->input('ses_secret'))
                    && ! filled($settings?->ses_secret)
                    && ! filled(config('services.ses.secret'))) {
                    $validator->errors()->add('ses_secret', 'Enter the Amazon SES secret access key.');
                }
            },
        ];
    }
}
