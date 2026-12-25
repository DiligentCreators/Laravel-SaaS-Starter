<?php

namespace App\Http\Requests\Domains;

use App\Models\Team;
use App\Support\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantDomainRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $team = $this->route('current_team');

        return $team instanceof Team && $this->user()?->hasWorkspacePermission($team, 'domains.create') === true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $hostname = strtolower(trim((string) $this->input('hostname')));
        $hostname = preg_replace('#^https?://#', '', $hostname) ?? $hostname;
        $hostname = rtrim(explode('/', $hostname)[0], '.');

        $this->merge(['hostname' => $hostname]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $centralDomain = Product::centralDomain();

        return [
            'hostname' => [
                'required',
                'string',
                'max:253',
                'regex:/^(?=.{1,253}$)(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/',
                Rule::unique('tenant_domains', 'hostname'),
                Rule::notIn([$centralDomain, 'www.'.$centralDomain, 'localhost', '127.0.0.1']),
                function (string $attribute, mixed $value, \Closure $fail) use ($centralDomain): void {
                    if (is_string($value) && str_ends_with($value, '.'.$centralDomain)) {
                        $fail(__('Subdomains of the central domain are reserved for team slugs.'));
                    }
                },
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hostname.regex' => __('Enter a valid hostname, such as app.example.com.'),
            'hostname.unique' => __('This hostname is already assigned to a team.'),
            'hostname.not_in' => __('This hostname is reserved.'),
        ];
    }
}
