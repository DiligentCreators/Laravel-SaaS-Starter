<?php

namespace App\Http\Controllers\Branches;

use App\Actions\Branches\CreateBranch;
use App\Audit\AuditLogger;
use App\Entitlements\EntitlementManager;
use App\Http\Controllers\Controller;
use App\Http\Requests\Branches\AssignBranchMemberRequest;
use App\Http\Requests\Branches\SaveBranchRequest;
use App\Models\Branch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    /**
     * Display the branches visible to the current user.
     */
    public function index(Request $request, Team $current_team): Response
    {
        Gate::authorize('viewAny', [Branch::class, $current_team]);

        $user = $request->user();
        $canManage = $user->hasWorkspacePermission($current_team, 'branches.create')
            || $user->hasWorkspacePermission($current_team, 'branches.edit');

        $branches = $current_team->branches()
            ->when(
                ! $canManage,
                fn ($query) => $query->whereHas('members', fn ($members) => $members->where('users.id', $user->id)),
            )
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $branch) => [
                'id' => $branch->id,
                'name' => $branch->name,
                'slug' => $branch->slug,
                'isDefault' => $branch->is_default,
            ]);

        return Inertia::render('branches/index', [
            'branches' => $branches,
            'canManageBranches' => $canManage,
        ]);
    }

    /**
     * Store a newly created branch.
     */
    public function store(SaveBranchRequest $request, Team $current_team, CreateBranch $createBranch, EntitlementManager $entitlements, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', [Branch::class, $current_team]);

        abort_unless(
            $entitlements->canAddBranch($current_team),
            403,
            __('This team has reached its branch limit.'),
        );

        $branch = $createBranch->handle(
            $current_team,
            $request->validated('name'),
            members: [$request->user()],
        );

        $auditLogger->record($request->user(), $current_team, 'branch.created', $branch);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branch created.')]);

        return to_route('branches.show', ['current_team' => $current_team, 'branch' => $branch]);
    }

    /**
     * Display the specified branch.
     */
    public function show(Request $request, Team $current_team, Branch $branch): Response
    {
        abort_unless($branch->team_id === $current_team->id, 404);

        Gate::authorize('view', $branch);

        $user = $request->user();

        return Inertia::render('branches/show', [
            'branch' => [
                'id' => $branch->id,
                'name' => $branch->name,
                'slug' => $branch->slug,
                'isDefault' => $branch->is_default,
            ],
            'members' => $branch->members()->orderBy('name')->get()->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
            ]),
            'availableMembers' => $current_team->members()
                ->orderBy('name')
                ->get()
                ->reject(fn (User $member) => $branch->members->contains('id', $member->id))
                ->values()
                ->map(fn (User $member) => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                ]),
            'canManageBranches' => $user->can('update', $branch),
        ]);
    }

    /**
     * Update the specified branch.
     */
    public function update(SaveBranchRequest $request, Team $current_team, Branch $branch): RedirectResponse
    {
        abort_unless($branch->team_id === $current_team->id, 404);

        Gate::authorize('update', $branch);

        $branch->update([
            'name' => $request->validated('name'),
            'slug' => Branch::uniqueSlugForTeam($current_team->id, $request->validated('name'), $branch->id),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branch updated.')]);

        return to_route('branches.show', ['current_team' => $current_team, 'branch' => $branch->fresh()]);
    }

    /**
     * Delete the specified branch.
     */
    public function destroy(Team $current_team, Branch $branch): RedirectResponse
    {
        abort_unless($branch->team_id === $current_team->id, 404);

        Gate::authorize('delete', $branch);

        $branch->members()->detach();
        $branch->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branch deleted.')]);

        return to_route('branches.index', ['current_team' => $current_team]);
    }

    /**
     * Assign a team member to the branch.
     */
    public function assignMember(AssignBranchMemberRequest $request, Team $current_team, Branch $branch): RedirectResponse
    {
        abort_unless($branch->team_id === $current_team->id, 404);

        Gate::authorize('assignMember', $branch);

        $branch->members()->syncWithoutDetaching([
            $request->integer('user_id') => ['team_id' => $current_team->id],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member assigned to branch.')]);

        return to_route('branches.show', ['current_team' => $current_team, 'branch' => $branch]);
    }

    /**
     * Remove a member from the branch.
     */
    public function removeMember(Team $current_team, Branch $branch, User $user): RedirectResponse
    {
        abort_unless($branch->team_id === $current_team->id, 404);

        Gate::authorize('assignMember', $branch);

        abort_if(
            $branch->is_default && $branch->members()->count() === 1,
            403,
            __('The default branch must keep at least one member.'),
        );

        $branch->members()->detach($user->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed from branch.')]);

        return to_route('branches.show', ['current_team' => $current_team, 'branch' => $branch]);
    }
}
