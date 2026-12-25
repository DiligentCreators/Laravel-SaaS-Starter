<?php

namespace App\Http\Requests\Teams;

use App\Models\Team;
use App\Rules\TeamName;
use App\Rules\ValidTenantSlug;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SaveTeamRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $team = $this->route('team') ?? $this->route('current_team');
        $ignoreTeamId = $team instanceof Team ? $team->id : null;

        return [
            'name' => ['required', 'string', 'max:255', new TeamName],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', new ValidTenantSlug($ignoreTeamId)],
        ];
    }

    /**
     * Normalize an optional slug before validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug')) {
            return;
        }

        $this->merge([
            'slug' => Str::lower(trim($this->string('slug')->toString())),
        ]);
    }
}
