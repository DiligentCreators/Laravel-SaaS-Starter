<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use Illuminate\Http\Request;

class AuthenticatedHomePath
{
    use RedirectsToCurrentTeam;

    /**
     * Resolve the post-authentication home URL for the current user.
     */
    public function __invoke(Request $request): string
    {
        return $this->redirectPathForCurrentTeam($request, '/dashboard');
    }
}
