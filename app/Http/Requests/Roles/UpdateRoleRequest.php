<?php

namespace App\Http\Requests\Roles;

use App\Models\Role;
use App\Models\Team;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $team = $this->route('current_team');

        return $team instanceof Team
            && $this->user()?->hasWorkspacePermission($team, 'roles.manage') === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $team = $this->route('current_team');
        $role = $this->route('role');
        $teamId = $team instanceof Team ? $team->id : 0;
        $roleId = $role instanceof Role ? $role->id : (int) $role;

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('roles', 'name')
                    ->where(fn ($query) => $query->where('team_id', $teamId)->where('guard_name', 'web'))
                    ->ignore($roleId),
                Rule::notIn(['Owner', 'Admin', 'Member', 'owner', 'admin', 'member']),
            ],
            'description' => ['nullable', 'string', 'max:255'],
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
            'name.unique' => __('A role with this name already exists in this workspace.'),
            'name.not_in' => __('That role name is reserved.'),
        ];
    }
}
