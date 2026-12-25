<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Routing\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * Start impersonating a tenant member.
     */
    public function store(Request $request, Team $team, User $user): RedirectResponse
    {
        abort_if($request->session()->has('impersonator_id'), 403);
        abort_unless($user->belongsToTeam($team), 404);
        abort_if($user->is($request->user()), 403);
        abort_if($user->isPlatformAdmin(), 403, __('Platform administrators cannot be impersonated.'));

        $impersonatorId = $request->user()->id;

        $this->auditLogger->record(
            $request->user(),
            $team,
            'platform.impersonation.started',
            $user,
            ['impersonated_user_id' => $user->id],
        );

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $impersonatorId);

        $user->switchTeam($team);

        return redirect()->to(app(TenantUrl::class)->dashboard($team));
    }

    /**
     * Stop the current impersonation session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');

        abort_unless(is_numeric($impersonatorId), 403);

        $impersonator = User::query()->findOrFail((int) $impersonatorId);

        abort_unless($impersonator->isPlatformAdmin(), 403);

        $impersonated = $request->user();

        Auth::login($impersonator);
        $request->session()->regenerate();

        $this->auditLogger->record(
            $impersonator,
            $impersonated?->currentTeam,
            'platform.impersonation.stopped',
            $impersonated,
        );

        return to_route('platform.overview');
    }
}
