<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\CreateTenant;
use App\Audit\AuditLogger;
use App\Entitlements\EntitlementManager;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreTenantRequest;
use App\Http\Requests\Platform\UpdateTenantStatusRequest;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function __construct(
        private EntitlementManager $entitlements,
        private AuditLogger $auditLogger,
        private ModuleManager $modules,
    ) {}

    /**
     * Display the platform tenant directory.
     */
    public function index(): Response
    {
        $tenants = Team::query()
            ->with('plan')
            ->withCount('members')
            ->orderBy('name')
            ->get()
            ->map(fn (Team $team) => [
                'id' => $team->id,
                'name' => $team->name,
                'slug' => $team->slug,
                'status' => $team->status->value,
                'statusLabel' => $team->status->label(),
                'isPersonal' => $team->is_personal,
                'plan' => $team->plan?->name,
                'membersCount' => $team->members_count,
            ]);

        return Inertia::render('platform/tenants/index', [
            'tenants' => $tenants,
        ]);
    }

    /**
     * Show the form for creating a tenant and owner.
     */
    public function create(): Response
    {
        return Inertia::render('platform/tenants/create');
    }

    /**
     * Store a newly created tenant and owner.
     */
    public function store(StoreTenantRequest $request, CreateTenant $createTenant): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        $team = $createTenant->handle($actor, [
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? null,
            'owner_mode' => $validated['owner_mode'],
            'owner_name' => $validated['owner_name'] ?? null,
            'owner_email' => $validated['owner_email'],
            'owner_password' => $validated['owner_password'] ?? null,
            'send_welcome' => $request->boolean('send_welcome'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant created.')]);

        return to_route('platform.tenants.show', $team);
    }

    /**
     * Display a tenant for platform administration.
     */
    public function show(Team $team): Response
    {
        $plan = $this->entitlements->plan($team);

        return Inertia::render('platform/tenants/show', [
            'tenant' => [
                'id' => $team->id,
                'name' => $team->name,
                'slug' => $team->slug,
                'status' => $team->status->value,
                'statusLabel' => $team->status->label(),
                'isPersonal' => $team->is_personal,
                'timezone' => $team->timezone,
                'locale' => $team->locale,
            ],
            'plan' => $plan === null ? null : [
                'name' => $plan->name,
                'slug' => $plan->slug,
            ],
            'members' => $team->members()->orderBy('name')->get()->map(function (User $member) {
                /** @var Membership $membership */
                $membership = $member->getRelation('pivot');

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'role' => $membership->role->value,
                    'canImpersonate' => ! $member->isPlatformAdmin(),
                ];
            }),
            'availableStatuses' => collect(TenantStatus::cases())
                ->filter(fn (TenantStatus $status) => $team->status->canTransitionTo($status))
                ->map(fn (TenantStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->values(),
            'modules' => $this->modules->tenantOverrideState($team),
            'activity' => AuditLog::query()
                ->withoutTenantScope()
                ->with('user')
                ->where('team_id', $team->id)
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (AuditLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'actor' => $log->user?->name,
                    'createdAt' => $log->created_at?->toIso8601String(),
                ]),
            'tab' => in_array(request()->string('tab')->toString(), ['overview', 'modules', 'members', 'activity'], true)
                ? request()->string('tab')->toString()
                : 'overview',
        ]);
    }

    /**
     * Update a tenant lifecycle status.
     */
    public function updateStatus(UpdateTenantStatusRequest $request, Team $team): RedirectResponse
    {
        $status = TenantStatus::from($request->validated('status'));

        abort_unless(
            $team->status->canTransitionTo($status),
            422,
            __('This status change is not allowed.'),
        );

        $team->forceFill(['status' => $status])->save();

        $this->auditLogger->record(
            $request->user(),
            $team,
            'platform.tenant.status.updated',
            $team,
            ['status' => $status->value],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant status updated.')]);

        return to_route('platform.tenants.show', $team);
    }
}
