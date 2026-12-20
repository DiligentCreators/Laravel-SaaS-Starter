<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('platform-admin:grant {email : The email address of the user}')]
#[Description('Grant platform administration access to an existing user')]
class GrantPlatformAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No user was found for that email address.');

            return self::FAILURE;
        }

        PlatformAdmin::query()->firstOrCreate([
            'user_id' => $user->id,
        ]);

        $this->info('Platform administration access granted.');

        return self::SUCCESS;
    }
}
