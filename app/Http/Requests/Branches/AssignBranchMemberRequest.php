<?php

namespace App\Http\Requests\Branches;

use App\Models\Branch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignBranchMemberRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ];
    }

    /**
     * Ensure the selected user belongs to the current team.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('user_id')) {
                    return;
                }

                $branch = $this->route('branch');

                if (! $branch instanceof Branch) {
                    return;
                }

                $isTeamMember = $branch->team->members()
                    ->where('users.id', $this->integer('user_id'))
                    ->exists();

                if (! $isTeamMember) {
                    $validator->errors()->add('user_id', __('The selected user is not a member of this team.'));
                }
            },
        ];
    }
}
