<?php

namespace App\Http\Controllers\Settings;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateTeamSettingsRequest;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Support\Product;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamSettingsController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * Show tenant settings.
     */
    public function edit(Request $request, Team $current_team): Response
    {
        abort_unless($request->user()->ownsTeam($current_team), 403);

        return Inertia::render('tenant-settings/edit', [
            'settings' => [
                'timezone' => $current_team->timezone,
                'locale' => $current_team->locale,
            ],
            'timezones' => DateTimeZone::listIdentifiers(),
            'locales' => [
                ['value' => 'en', 'label' => 'English'],
                ['value' => 'ur', 'label' => 'Urdu'],
            ],
            'domainsEnabled' => Product::moduleEnabled('domains'),
            'domains' => Product::moduleEnabled('domains')
                ? $current_team->domains()
                    ->orderBy('hostname')
                    ->get()
                    ->map(fn (TenantDomain $domain) => [
                        'id' => $domain->id,
                        'hostname' => $domain->hostname,
                        'type' => $domain->type->value,
                        'verified' => $domain->isVerified(),
                        'verificationHost' => $domain->verificationHost(),
                        'verificationValue' => $domain->verificationValue(),
                    ])
                : [],
        ]);
    }

    /**
     * Update tenant settings.
     */
    public function update(UpdateTeamSettingsRequest $request, Team $current_team): RedirectResponse
    {
        abort_unless($request->user()->ownsTeam($current_team), 403);

        $current_team->forceFill($request->safe()->only(['timezone', 'locale']))->save();

        $this->auditLogger->record(
            $request->user(),
            $current_team,
            'team.settings.updated',
            $current_team,
            $request->safe()->only(['timezone', 'locale']),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team settings updated.')]);

        return to_route('team-settings.edit', $current_team);
    }
}
