<?php

namespace App\Http\Requests\Settings;

use App\Models\Team;
use App\Rules\TeamName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $team = $this->route('current_team');
        $canRename = $team instanceof Team
            && ($this->user()?->can('update', $team) ?? false);

        return [
            'name' => $canRename
                ? ['sometimes', 'required', 'string', 'max:255', new TeamName]
                : ['prohibited'],
            'timezone' => ['required', 'timezone:all'],
            'locale' => ['required', 'string', Rule::in(['en', 'ur'])],
        ];
    }
}
