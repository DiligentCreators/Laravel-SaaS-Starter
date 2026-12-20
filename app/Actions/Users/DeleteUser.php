<?php

namespace App\Actions\Users;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteUser
{
    /**
     * Delete the user account without orphaning owned teams.
     */
    public function handle(User $user): void
    {
        if ($this->ownsTeamsRequiringTransfer($user)) {
            throw ValidationException::withMessages([
                'account' => __('Transfer ownership or delete teams you own before deleting your account.'),
            ]);
        }

        DB::transaction(function () use ($user): void {
            $user->ownedTeams()
                ->where('teams.is_personal', true)
                ->get()
                ->each(function (Team $team): void {
                    $team->invitations()->delete();
                    $team->memberships()->delete();
                    $team->delete();
                });

            $user->delete();
        });
    }

    /**
     * Determine whether the user owns teams that must be transferred or deleted first.
     */
    public function ownsTeamsRequiringTransfer(User $user): bool
    {
        return $user->ownedTeams()
            ->where(function ($query) use ($user): void {
                $query->where('teams.is_personal', false)
                    ->orWhereHas('members', function ($members) use ($user): void {
                        $members->where('users.id', '!=', $user->id);
                    });
            })
            ->exists();
    }
}
