<?php

namespace App\Http\Requests\Settings;

use App\Actions\Users\DeleteUser;
use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    public function __construct(private DeleteUser $deleteUser)
    {
        parent::__construct();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if (! $user instanceof User) {
                    return;
                }

                if ($this->deleteUser->ownsTeamsRequiringTransfer($user)) {
                    $validator->errors()->add(
                        'account',
                        __('Transfer ownership or delete teams you own before deleting your account.'),
                    );
                }
            },
        ];
    }
}
