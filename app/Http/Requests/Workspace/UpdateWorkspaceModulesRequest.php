<?php

namespace App\Http\Requests\Workspace;

use App\Models\Team;
use App\Modules\ModuleManager;
use App\Modules\ModuleRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkspaceModulesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $team = $this->route('current_team');

        return $team instanceof Team
            && $this->user()?->hasWorkspacePermission($team, 'modules.manage') === true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $team = $this->route('current_team');
        $manager = app(ModuleManager::class);
        $modules = [];

        foreach (app(ModuleRegistry::class)->all() as $module) {
            $key = $module->key();

            if ($key === 'platform') {
                continue;
            }

            $allowed = $team instanceof Team && $manager->allowedByCentral($team, $key) && ! $module->locked();

            if (! $allowed && ! $this->exists('modules.'.$key)) {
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
        $team = $this->route('current_team');
        $manager = app(ModuleManager::class);
        $rules = [
            'modules' => ['required', 'array'],
        ];

        foreach (app(ModuleRegistry::class)->all() as $module) {
            $key = $module->key();

            if ($key === 'platform') {
                continue;
            }

            $rules['modules.'.$key] = ['required', 'boolean'];

            if ($module->locked() || ! ($team instanceof Team) || ! $manager->allowedByCentral($team, $key)) {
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
            'modules.required' => __('Choose the modules this workspace can use.'),
            'modules.*.declined' => __('A module disabled by Central cannot be enabled for this workspace.'),
        ];
    }
}
