<?php

namespace App\Http\Responses\Concerns;

use App\Models\Team;
use App\Routing\CentralUrl;
use App\Routing\TenantUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

trait RedirectsToCurrentTeam
{
    protected function redirectPathForCurrentTeam(Request $request, string $redirect): string
    {
        $user = $request->user();

        abort_if(! $user, 403);

        if ($user->isPlatformAdmin() && $user->teams()->doesntExist()) {
            return app(CentralUrl::class)->overview();
        }

        $team = $this->currentTeam($request);

        URL::defaults(['current_team' => $team->slug]);

        if ($redirect === '/dashboard' || $redirect === 'dashboard' || str_ends_with($redirect, '/dashboard')) {
            return app(TenantUrl::class)->dashboard($team);
        }

        return app(TenantUrl::class)->to($team, ltrim($redirect, '/'));
    }

    protected function currentTeam(Request $request): Team
    {
        $user = $request->user();

        abort_if(! $user, 403);

        $team = $user->currentTeam ?? $user->personalTeam() ?? $user->teams()->first();

        abort_if(! $team, 403);

        return $team;
    }
}
