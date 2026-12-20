<?php

namespace App\Actions\Api;

use App\Models\User;
use Laravel\Sanctum\NewAccessToken;

class IssueApiToken
{
    /**
     * Issue a personal access token for the given user.
     *
     * @param  list<string>  $abilities
     */
    public function handle(User $user, string $name, array $abilities): NewAccessToken
    {
        return $user->createToken(
            $name,
            $abilities,
            now()->addDays((int) config('api.token_lifetime_days')),
        );
    }
}
