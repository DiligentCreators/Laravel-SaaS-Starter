<?php

namespace App\Http\Requests\Platform;

use App\WebPush\WebPushSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateWebPushSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPlatformAdmin() ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'enabled' => $this->boolean('enabled'),
            'vapid_public_key' => $this->filled('vapid_public_key') ? $this->string('vapid_public_key')->toString() : null,
            'vapid_subject' => $this->filled('vapid_subject') ? $this->string('vapid_subject')->toString() : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'vapid_public_key' => ['nullable', 'string', 'max:255'],
            'vapid_private_key' => ['nullable', 'string', 'max:255'],
            'vapid_subject' => ['nullable', 'string', 'max:255'],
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
            'enabled.required' => 'Choose whether Web Push is enabled.',
            'vapid_subject.required' => 'Enter a VAPID subject.',
        ];
    }

    /**
     * Ensure keys and a valid subject exist before Web Push can be enabled.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $subject = $this->input('vapid_subject');

                if (filled($subject) && ! $this->isValidSubject((string) $subject)) {
                    $validator->errors()->add('vapid_subject', 'Enter a VAPID subject that starts with mailto: or https://.');
                }

                if (! $this->boolean('enabled')) {
                    return;
                }

                $settings = app(WebPushSettings::class);

                if (! filled($subject) && ! filled($settings->subject())) {
                    $validator->errors()->add('vapid_subject', 'Enter a VAPID subject.');
                }

                if (! filled($this->input('vapid_public_key')) && ! filled($settings->publicKey())) {
                    $validator->errors()->add('vapid_public_key', 'Enter the VAPID public key or generate a key pair.');
                }

                if (! filled($this->input('vapid_private_key')) && ! filled($settings->privateKey())) {
                    $validator->errors()->add('vapid_private_key', 'Enter the VAPID private key or generate a key pair.');
                }
            },
        ];
    }

    private function isValidSubject(string $subject): bool
    {
        return str_starts_with($subject, 'mailto:') || str_starts_with($subject, 'https://');
    }
}
