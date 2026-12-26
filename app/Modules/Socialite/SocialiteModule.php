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
        return 'Let members sign in with Google or GitHub.';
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
