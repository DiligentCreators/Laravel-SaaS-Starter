<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\CreateTenant;
use App\Audit\AuditActionLabels;
use App\Audit\AuditLogger;
use App\Branding\BrandAssetUrls;
use App\Entitlements\EntitlementManager;
use App\Enums\TeamRole;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreTenantRequest;
use App\Http\Requests\Platform\UpdateTenantStatusRequest;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Routing\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function __construct(
        private EntitlementManager $entitlements,
        private AuditLogger $auditLogger,
        private ModuleManager $modules,
        private TenantUrl $tenantUrl,
        private BrandAssetUrls $brandAssets,
    ) {}

    /**
     * Display the platform tenant directory.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::enum(TenantStatus::class)],
        ]);

        $search = $filters['q'] ?? null;
        $status = $filters['status'] ?? null;

        $tenants = Team::query()
            ->with('plan')
            ->withCount('members')
            ->with(['members' => fn ($query) => $query->where('team_members.role', TeamRole::Owner->value)])
            ->when($search, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%')
                        ->orWhereHas('members', function ($query) use ($search): void {
                            $query->where('team_members.role', TeamRole::Owner->value)
                                ->where('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($status, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(function (Team $team) {
                $owner = $team->members->first();

                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'slug' => $team->slug,
                    'status' => $team->status->value,
                    'statusLabel' => $team->status->label(),
                    'isPersonal' => $team->is_personal,
                    'plan' => $team->plan?->name,
                    'membersCount' => $team->members_count,
                    'ownerEmail' => $owner?->email,
                    'url' => $this->tenantUrl->to($team, ''),
                    'createdAt' => $team->created_at?->toIso8601String(),
                    'modules' => collect($this->modules->workspaceModuleState($team))
                        ->filter(fn (array $module) => $module['enabled'])
                        ->map(fn (array $module) => [
                            'key' => $module['key'],
                            'name' => $module['name'],
                        ])
                        ->values(),
                    'impersonateUserId' => $owner instanceof User && ! $owner->isPlatformAdmin()
                        ? $owner->id
                        : null,
                    'logoUrl' => $this->brandAssets->workspaceLogoUrl($team),
                ];
            });

        return Inertia::render('platform/tenants/index', [
            'tenants' => $tenants,
            'filters' => [
                'q' => $search ?? '',
                'status' => $status ?? '',
            ],
            'statuses' => collect(TenantStatus::cases())->map(fn (TenantStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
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
        $owner = $team->owner();
        $enabledModules = collect($this->modules->workspaceModuleState($team))
            ->filter(fn (array $module) => $module['enabled'])
            ->count();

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
                'url' => $this->tenantUrl->to($team, ''),
                'createdAt' => $team->created_at?->toIso8601String(),
                'logoUrl' => $this->brandAssets->workspaceLogoUrl($team),
                'membersCount' => $team->members()->count(),
                'enabledModulesCount' => $enabledModules,
                'owner' => $owner instanceof User ? [
                    'name' => $owner->name,
                    'email' => $owner->email,
                ] : null,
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
                    'actionLabel' => AuditActionLabels::label($log->action),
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
