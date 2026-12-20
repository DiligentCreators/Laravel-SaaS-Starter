<?php

namespace App\Http\Controllers\Domains;

use App\Audit\AuditLogger;
use App\Domains\VerifyTenantDomain;
use App\Enums\TenantDomainType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Domains\StoreTenantDomainRequest;
use App\Models\Team;
use App\Models\TenantDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TenantDomainController extends Controller
{
    /**
     * Store a custom domain for the team.
     */
    public function store(StoreTenantDomainRequest $request, Team $current_team, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', [TenantDomain::class, $current_team]);

        $domain = $current_team->domains()->create([
            'hostname' => $request->validated('hostname'),
            'type' => TenantDomainType::Custom,
            'verification_token' => Str::random(40),
        ]);

        $auditLogger->record($request->user(), $current_team, 'domain.created', $domain, [
            'hostname' => $domain->hostname,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Domain added. Publish the DNS record, then verify it.')]);

        return to_route('team-settings.edit', $current_team);
    }

    /**
     * Verify a custom domain from its DNS TXT record.
     */
    public function verify(Request $request, Team $current_team, TenantDomain $domain, VerifyTenantDomain $verifyTenantDomain, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('update', $domain);

        abort_unless($domain->team_id === $current_team->id, 404);

        if ($domain->isVerified()) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Domain is already verified.')]);

            return to_route('team-settings.edit', $current_team);
        }

        if (! $verifyTenantDomain->handle($domain)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The DNS TXT record was not found yet.')]);

            return to_route('team-settings.edit', $current_team);
        }

        $auditLogger->record($request->user(), $current_team, 'domain.verified', $domain, [
            'hostname' => $domain->hostname,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Domain verified.')]);

        return to_route('team-settings.edit', $current_team);
    }

    /**
     * Remove a custom domain from the team.
     */
    public function destroy(Request $request, Team $current_team, TenantDomain $domain, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('delete', $domain);

        abort_unless($domain->team_id === $current_team->id, 404);

        $auditLogger->record($request->user(), $current_team, 'domain.deleted', $domain, [
            'hostname' => $domain->hostname,
        ]);

        $domain->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Domain removed.')]);

        return to_route('team-settings.edit', $current_team);
    }
}
