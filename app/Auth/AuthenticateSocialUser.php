<?php

namespace App\Auth;

use App\Actions\Teams\CreateTeam;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Features;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class AuthenticateSocialUser
{
    public function __construct(private CreateTeam $createTeam) {}

    /**
     * Find, link, or create a local user from a social identity.
     */
    public function handle(string $provider, SocialiteUser $socialUser): User
    {
        $providerId = (string) $socialUser->getId();
        $email = Str::lower(trim((string) $socialUser->getEmail()));
        $name = trim((string) ($socialUser->getName() ?: $socialUser->getNickname() ?: 'Social user'));

        if ($providerId === '') {
            throw ValidationException::withMessages([
                'email' => __('The social provider did not return an account identifier.'),
            ]);
        }

        $existingAccount = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_id', $providerId)
            ->first();

        if ($existingAccount !== null) {
            return $existingAccount->user;
        }

        if ($email === '') {
            throw ValidationException::withMessages([
                'email' => __('The social provider did not return an email address.'),
            ]);
        }

        return DB::transaction(function () use ($provider, $providerId, $email, $name): User {
            $user = User::query()->where('email', $email)->first();

            if ($user !== null && $user->socialAccounts()->where('provider', $provider)->exists()) {
                throw ValidationException::withMessages([
                    'email' => __('This email is already linked to a different social account.'),
                ]);
            }

            if ($user === null) {
                if (! Features::enabled(Features::registration())) {
                    throw ValidationException::withMessages([
                        'email' => __('No account exists for this email address.'),
                    ]);
                }

                $user = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::password(32),
                ]);

                $user->forceFill(['email_verified_at' => now()])->save();

                $this->createTeam->handle($user, $user->name."'s Team", isPersonal: true);
            } elseif ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_id' => $providerId,
            ]);

            return $user->fresh() ?? $user;
        });
    }
}
