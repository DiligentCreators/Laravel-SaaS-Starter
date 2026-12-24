<?php

namespace App\Modules\Socialite;

use App\Modules\Module;

class SocialiteModule extends Module
{
    public function key(): string
    {
        return 'socialite';
    }

    public function name(): string
    {
        return 'Socialite';
    }

    public function description(): string
    {
        return 'Google and GitHub sign-in.';
    }

    public function category(): string
    {
        return 'optional';
    }

    public function enabledByDefault(): bool
    {
        return false;
    }
}
