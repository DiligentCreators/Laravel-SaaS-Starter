<?php

namespace App\Http\Requests\Platform;

use App\Enums\TenantIdentification;
use App\Product\ProductSettings;
use App\Routing\CentralPrefix;
use App\Rules\ValidCentralPrefix;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPlatformAdmin() ?? false;
    }

    /**
     * Settings hub URL for the tab that submitted this form.
     */
    public function settingsHubUrl(): string
    {
        return route('platform.settings', ['tab' => $this->settingsTab()]);
    }

    /**
     * Resolve the settings tab from the submitting page.
     */
    public function settingsTab(): string
    {
        $referer = (string) $this->headers->get('referer', '');
        $query = parse_url($referer, PHP_URL_QUERY);

        if (! is_string($query) || $query === '') {
            return 'general';
        }

        $params = [];
        parse_str($query, $params);

        return ($params['tab'] ?? null) === 'routing' ? 'routing' : 'general';
    }

    /**
     * Keep validation errors on the settings hub instead of the legacy product URL.
     */
    protected function getRedirectUrl(): string
    {
        return $this->settingsHubUrl();
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $modules = collect(app(ProductSettings::class)->moduleKeys())
            ->mapWithKeys(fn (string $key) => [
                $key => $this->boolean('modules.'.$key),
            ])
            ->all();

        $modules['platform'] = true;

        $this->merge([
            'modules' => $modules,
            'demo_enabled' => $this->boolean('demo_enabled'),
            'support_address' => $this->filled('support_address') ? $this->string('support_address')->toString() : null,
            'sms_from' => $this->filled('sms_from') ? $this->string('sms_from')->toString() : null,
            'central_prefix' => $this->filled('central_prefix')
                ? $this->string('central_prefix')->trim()->lower()->toString()
                : app(CentralPrefix::class)->current(),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $moduleKeys = app(ProductSettings::class)->moduleKeys();

        return [
            'product_name' => ['required', 'string', 'max:255'],
            'central_prefix' => ['required', 'string', new ValidCentralPrefix],
            'confirm_prefix' => ['nullable', 'string', 'max:32'],
            'identification' => ['required', 'string', Rule::enum(TenantIdentification::class)],
            'confirm_routing' => ['nullable', 'string', 'max:32'],
            'central_domain' => ['required', 'string', 'max:255'],
            'domain_verification_prefix' => ['required', 'string', 'max:255'],
            'modules' => ['required', 'array'],
            'modules.*' => ['boolean'],
            ...collect($moduleKeys)->mapWithKeys(
                fn (string $key) => ['modules.'.$key => ['required', 'boolean']],
            )->all(),
            'support_address' => ['nullable', 'email', 'max:255'],
            'sms_driver' => ['required', 'string', Rule::in(['log'])],
            'sms_from' => ['nullable', 'string', 'max:255'],
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'google_client_secret' => ['nullable', 'string', 'max:255'],
            'google_redirect_uri' => ['nullable', 'url', 'max:255'],
            'github_client_id' => ['nullable', 'string', 'max:255'],
            'github_client_secret' => ['nullable', 'string', 'max:255'],
            'github_redirect_uri' => ['nullable', 'url', 'max:255'],
            'stripe_key' => ['nullable', 'string', 'max:255'],
            'stripe_secret' => ['nullable', 'string', 'max:255'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:255'],
            'cashier_currency' => ['required', 'string', 'size:3'],
            'reverb_app_id' => ['nullable', 'string', 'max:255'],
            'reverb_app_key' => ['nullable', 'string', 'max:255'],
            'reverb_app_secret' => ['nullable', 'string', 'max:255'],
            'reverb_host' => ['nullable', 'string', 'max:255'],
            'reverb_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'reverb_scheme' => ['nullable', 'string', Rule::in(['http', 'https'])],
            'demo_enabled' => ['required', 'boolean'],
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
            'product_name.required' => 'Enter the product name.',
            'identification.required' => 'Choose a tenant identification mode.',
            'identification.enum' => 'Choose a supported tenant identification mode.',
            'central_domain.required' => 'Enter the central domain.',
            'domain_verification_prefix.required' => 'Enter the domain verification prefix.',
            'support_address.email' => 'Enter a valid support email address.',
            'sms_driver.required' => 'Choose an SMS driver.',
            'sms_driver.in' => 'Choose a supported SMS driver.',
            'cashier_currency.required' => 'Enter the billing currency.',
            'cashier_currency.size' => 'Enter a three-letter billing currency code.',
            'google_redirect_uri.url' => 'Enter a valid Google redirect URI.',
            'github_redirect_uri.url' => 'Enter a valid GitHub redirect URI.',
            'central_prefix.required' => 'Enter the Central URL prefix.',
        ];
    }

    /**
     * Require confirmation when the Central prefix or routing mode changes.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $currentPrefix = app(CentralPrefix::class)->current();
                $nextPrefix = strtolower((string) $this->input('central_prefix', $currentPrefix));

                if ($nextPrefix !== $currentPrefix && $this->string('confirm_prefix')->toString() !== $nextPrefix) {
                    $validator->errors()->add('confirm_prefix', __('Type the new Central URL prefix to confirm this change.'));
                }

                $currentMode = (string) config('product.identification');
                $nextMode = (string) $this->input('identification', $currentMode);

                if ($nextMode !== $currentMode && $this->string('confirm_routing')->toString() !== 'SWITCH') {
                    $validator->errors()->add('confirm_routing', __('Type SWITCH to confirm the tenant routing mode change.'));
                }
            },
        ];
    }
}
