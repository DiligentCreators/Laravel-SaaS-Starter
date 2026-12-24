<?php

namespace App\Http\Requests\Platform;

use App\Modules\ModuleManager;
use App\Modules\ModuleRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantModulesRequest extends FormRequest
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
        $manager = app(ModuleManager::class);
        $modules = [];

        foreach (app(ModuleRegistry::class)->all() as $module) {
            $key = $module->key();

            if (($module->locked() || ! $manager->globallyEnabled($key)) && ! $this->exists('modules.'.$key)) {
                $modules[$key] = false;

                continue;
            }

            $modules[$key] = $this->boolean('modules.'.$key);
        }

        $this->merge([
            'modules' => $modules,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $manager = app(ModuleManager::class);
        $rules = [
            'modules' => ['required', 'array'],
        ];

        foreach (app(ModuleRegistry::class)->all() as $module) {
            $key = $module->key();
            $rules['modules.'.$key] = ['required', 'boolean'];

            if ($module->locked() || ! $manager->globallyEnabled($key)) {
                $rules['modules.'.$key][] = 'declined';
            }
        }

        return $rules;
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'modules.required' => 'Choose the modules this tenant can use.',
            'modules.*.declined' => 'A globally disabled or locked module cannot be enabled for one tenant.',
        ];
    }
}
