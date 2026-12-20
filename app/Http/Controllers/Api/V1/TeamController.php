<?php

namespace App\Http\Controllers\Api\V1;

use App\Entitlements\EntitlementManager;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TeamEntitlementResource;
use App\Http\Resources\Api\V1\TeamResource;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamController extends Controller
{
    public function __construct(private EntitlementManager $entitlements) {}

    /**
     * List the teams the authenticated user can access.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $teams = $request->user()
            ->teams()
            ->wherePivot('status', MembershipStatus::Active->value)
            ->orderBy('teams.name')
            ->get();

        return TeamResource::collection($teams);
    }

    /**
     * Display a team the authenticated user belongs to.
     */
    public function show(Request $request, Team $team): TeamResource
    {
        $team = $request->user()
            ->teams()
            ->where('teams.id', $team->id)
            ->firstOrFail();

        return new TeamResource($team);
    }

    /**
     * Display the team's local plan and entitlement usage.
     */
    public function entitlements(Team $team): TeamEntitlementResource
    {
        $plan = $this->entitlements->plan($team);

        return new TeamEntitlementResource([
            'plan' => $plan === null ? null : [
                'name' => $plan->name,
                'slug' => $plan->slug,
            ],
            'seats' => $this->entitlements->usedSeats($team),
            'seat_limit' => $this->entitlements->limit($team, 'seats'),
            'branches' => $team->branches()->count(),
            'branch_limit' => $this->entitlements->limit($team, 'branches'),
        ]);
    }
}
