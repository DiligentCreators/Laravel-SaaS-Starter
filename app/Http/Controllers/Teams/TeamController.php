<?php

namespace App\Http\Controllers\Teams;

use App\Actions\Teams\CreateTeam;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\DeleteTeamRequest;
use App\Http\Requests\Teams\SaveTeamRequest;
use App\Models\Team;
use App\Models\User;
use App\Routing\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class TeamController extends Controller
{
    /**
     * Display a listing of the user's teams.
     */
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        $team = $user?->currentTeam;

        if ($team !== null) {
            return to_route('team.show', ['current_team' => $team->slug]);
        }

        if ($user?->isPlatformAdmin()) {
            return to_route('platform.overview');
        }

        return to_route('dashboard');
    }

    /**
     * Store a newly created team.
     */
    public function store(SaveTeamRequest $request, CreateTeam $createTeam): RedirectResponse
    {
        Gate::authorize('create', Team::class);

        $team = $createTeam->handle($request->user(), $request->validated('name'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team created.')]);

        return to_route('team.show', ['current_team' => $team->slug]);
    }

    /**
     * Redirect legacy team management into the workspace Team & Staff page.
     */
    public function edit(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('view', $team);

        return to_route('team.show', ['current_team' => $team->slug]);
    }

    /**
     * Update the specified team.
     */
    public function update(SaveTeamRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('update', $team);

        $team = DB::transaction(function () use ($request, $team) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            $team->update(['name' => $request->validated('name')]);

            return $team;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team updated.')]);

        return to_route('team.show', ['current_team' => $team->slug]);
    }

    /**
     * Switch the user's current team.
     */
    public function switch(Request $request, Team $team): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $user->belongsToTeam($team), 403);

        $user->switchTeam($team);

        $targetUrl = app(TenantUrl::class)->dashboard($team);

        if ($request->header('X-Inertia') && ! $this->isSameOrigin($request, $targetUrl)) {
            return Inertia::location($targetUrl);
        }

        return redirect()->to($targetUrl);
    }

    /**
     * Determine whether the target URL shares the current request origin.
     */
    private function isSameOrigin(Request $request, string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return false;
        }

        if (! isset($parts['host'])) {
            return true;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? $request->getScheme()));
        $host = strtolower((string) $parts['host']);
        $port = $this->effectivePort($scheme, $parts['port'] ?? null);

        return $scheme === strtolower($request->getScheme())
            && $host === strtolower($request->getHost())
            && $port === $this->effectivePort(strtolower($request->getScheme()), $request->getPort());
    }

    /**
     * Normalize a URL port, including scheme defaults.
     */
    private function effectivePort(string $scheme, int|string|null $port): int
    {
        if (is_numeric($port)) {
            return (int) $port;
        }

        return $scheme === 'https' ? 443 : 80;
    }

    /**
     * Leave the specified team.
     */
    public function leave(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('leave', $team);

        $user = $request->user();

        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        $team->memberships()
            ->where('user_id', $user->id)
            ->delete();

        $team->branches()->each(function ($branch) use ($user): void {
            $branch->members()->detach($user->id);
        });

        if ($fallbackTeam) {
            $user->switchTeam($fallbackTeam);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You left the team ":name"', ['name' => $team->name])]);

        return to_route('teams.index');
    }

    /**
     * Delete the specified team.
     */
    public function destroy(DeleteTeamRequest $request, Team $team): RedirectResponse
    {
        $user = $request->user();
        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        DB::transaction(function () use ($user, $team) {
            User::where('current_team_id', $team->id)
                ->where('id', '!=', $user->id)
                ->each(fn (User $affectedUser) => $affectedUser->switchTeam($affectedUser->personalTeam()));

            $team->invitations()->delete();
            $team->memberships()->delete();
            $team->delete();
        });

        if ($fallbackTeam) {
            $user->switchTeam($fallbackTeam);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team deleted.')]);

        return to_route('teams.index');
    }
}
