<?php

namespace App\Http\Requests\Platform;

use App\Billing\IsoCurrencies;
use App\Enums\BillingMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBillingSettingRequest extends FormRequest
{
    public const MAX_PRICE_MINOR = 100_000_000;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPlatformAdmin() ?? false;
    }

    /**
     * Normalize the currency code before validation.
     */
    protected function prepareForValidation(): void
    {
        $merge = [
            'billing_currency' => strtolower((string) $this->input('billing_currency', 'usd')),
        ];

        if ($this->filled('workspace_price') && ! $this->filled('workspace_price_minor')) {
            $merge['workspace_price_minor'] = $this->toMinorUnits($this->input('workspace_price'));
        }

        $modulePrices = $this->input('module_prices');
        $pricesInMajor = $this->boolean('prices_in_major');

        if (is_array($modulePrices)) {
            $merge['module_prices'] = collect($modulePrices)
                ->map(function (mixed $price) use ($pricesInMajor): mixed {
                    if ($pricesInMajor || is_float($price) || (is_string($price) && str_contains($price, '.'))) {
                        return $this->toMinorUnits($price);
                    }

                    return $price;
                })
                ->all();
        }

        $this->merge($merge);
    }

    /**
     * Convert a major-unit amount into stored minor units.
     */
    private function toMinorUnits(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'billing_mode' => ['required', 'string', Rule::enum(BillingMode::class)],
            'workspace_price_minor' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PRICE_MINOR],
            'module_prices' => ['required', 'array'],
            'module_prices.*' => ['integer', 'min:0', 'max:'.self::MAX_PRICE_MINOR],
            'billing_currency' => ['required', 'string', 'size:3', Rule::in(IsoCurrencies::CODES)],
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
            'billing_mode.required' => 'Choose a billing mode.',
            'billing_mode.enum' => 'Choose a supported billing mode.',
            'workspace_price_minor.required' => 'Enter the workspace price in minor units.',
            'workspace_price_minor.integer' => 'Enter the workspace price as a whole number of minor units.',
            'workspace_price_minor.max' => 'The workspace price is too large.',
            'module_prices.*.integer' => 'Enter each module price as a whole number of minor units.',
            'module_prices.*.max' => 'A module price is too large.',
            'billing_currency.size' => 'Enter a three-letter billing currency code.',
            'billing_currency.in' => 'Enter a supported ISO 4217 currency code.',
        ];
    }
}
