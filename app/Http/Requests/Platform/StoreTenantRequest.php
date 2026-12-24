<?php

namespace App\Http\Requests\Platform;

use App\Concerns\PasswordValidationRules;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPlatformAdmin() ?? false;
    }

    /**
     * Normalize tenant and owner input before validation.
     */
    protected function prepareForValidation(): void
    {
        $slug = $this->string('slug')->trim()->lower()->toString();

        $this->merge([
            'slug' => $slug === '' ? null : $slug,
            'owner_email' => $this->string('owner_email')->trim()->lower()->toString(),
            'send_welcome' => $this->boolean('send_welcome'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $creatingOwner = $this->input('owner_mode') === 'new';

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique(Team::class, 'slug')],
            'owner_mode' => ['required', 'string', Rule::in(['new', 'existing'])],
            'owner_name' => [$creatingOwner ? 'required' : 'nullable', 'string', 'max:255'],
            'owner_email' => [
                'required',
                'string',
                'email',
                'max:255',
                $creatingOwner
                    ? Rule::unique(User::class, 'email')
                    : Rule::exists(User::class, 'email'),
            ],
            'owner_password' => $creatingOwner
                ? $this->passwordRules()
                : ['nullable'],
            'send_welcome' => ['required', 'boolean'],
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
            'owner_email.exists' => __('No user exists with that email address.'),
            'owner_email.unique' => __('A user with that email already exists. Link the existing account instead.'),
        ];
    }
}
