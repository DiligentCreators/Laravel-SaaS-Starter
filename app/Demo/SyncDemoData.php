<?php

namespace App\Demo;

use App\Actions\Branches\CreateBranch;
use App\Actions\Teams\CreateTeam;
use App\Enums\MembershipStatus;
use App\Enums\TeamRole;
use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Team;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SyncDemoData
{
    public function __construct(
        private CreateTeam $createTeam,
        private CreateBranch $createBranch,
        private TenantContext $tenantContext,
    ) {}

    /**
     * Seed demo data when enabled, otherwise remove previously seeded demo records.
     */
    public function sync(): void
    {
        $this->tenantContext->bypass(function (): void {
            if (! config('demo.enabled')) {
                $this->purge();

                return;
            }

            $password = (string) config('demo.password');

            if (trim($password) === '') {
                throw new RuntimeException('DEMO_PASSWORD must be set when DEMO_ENABLED is true.');
            }

            DB::transaction(function () use ($password): void {
                $this->seed($password);
            });
        });
    }

    /**
     * Remove demo users and demo teams without touching other records.
     */
    public function purge(): void
    {
        $this->tenantContext->bypass(function (): void {
            DB::transaction(function (): void {
                $demoUserIds = User::query()->where('is_demo', true)->pluck('id');
                $demoTeamIds = Team::withTrashed()->where('is_demo', true)->pluck('id');

                if ($demoTeamIds->isNotEmpty()) {
                    User::query()
                        ->whereIn('current_team_id', $demoTeamIds)
                        ->update(['current_team_id' => null]);

                    Team::withTrashed()
                        ->whereIn('id', $demoTeamIds)
                        ->get()
                        ->each(fn (Team $team) => $team->forceDelete());
                }

                if ($demoUserIds->isNotEmpty()) {
                    DB::table('sessions')->whereIn('user_id', $demoUserIds)->delete();

                    User::query()
                        ->whereIn('id', $demoUserIds)
                        ->get()
                        ->each(function (User $user): void {
                            $user->tokens()->delete();
                            $user->notifications()->delete();
                            $user->delete();
                        });
                }
            });
        });
    }

    /**
     * Create or refresh the demo catalog.
     */
    private function seed(string $password): void
    {
        $platformAdmin = $this->ensureUser('Demo Platform Admin', 'demo.platform@example.com', $password, withPersonalTeam: false);
        PlatformAdmin::query()->firstOrCreate(['user_id' => $platformAdmin->id]);

        $centralOwner = $this->ensureUser('Demo Owner', 'demo.owner@example.com', $password);
        $centralAdmin = $this->ensureUser('Demo Admin', 'demo.admin@example.com', $password);
        $centralMember = $this->ensureUser('Demo Member', 'demo.member@example.com', $password);

        $centralTeam = $this->ensureOrganization(
            name: 'Central Demo',
            slug: 'demo-central',
            status: TenantStatus::Active,
            planSlug: 'free',
            owner: $centralOwner,
            admin: $centralAdmin,
            member: $centralMember,
        );

        $centralOwner->switchTeam($centralTeam);
        $centralAdmin->switchTeam($centralTeam);
        $centralMember->switchTeam($centralTeam);

        foreach ($this->tenants() as $tenant) {
            $owner = $this->ensureUser($tenant['name'].' Owner', $tenant['slug'].'.owner@example.com', $password);
            $admin = $this->ensureUser($tenant['name'].' Admin', $tenant['slug'].'.admin@example.com', $password);
            $member = $this->ensureUser($tenant['name'].' Member', $tenant['slug'].'.member@example.com', $password);

            $team = $this->ensureOrganization(
                name: $tenant['name'],
                slug: $tenant['slug'],
                status: $tenant['status'],
                planSlug: $tenant['plan'],
                owner: $owner,
                admin: $admin,
                member: $member,
            );

            $owner->switchTeam($team);
            $admin->switchTeam($team);
            $member->switchTeam($team);
        }
    }

    /**
     * Get the five demo tenants and their lifecycle or plan differences.
     *
     * @return list<array{name: string, slug: string, status: TenantStatus, plan: string}>
     */
    private function tenants(): array
    {
        return [
            ['name' => 'Northwind', 'slug' => 'demo-northwind', 'status' => TenantStatus::Active, 'plan' => 'free'],
            ['name' => 'Contoso', 'slug' => 'demo-contoso', 'status' => TenantStatus::Active, 'plan' => 'pro'],
            ['name' => 'Fabrikam', 'slug' => 'demo-fabrikam', 'status' => TenantStatus::Suspended, 'plan' => 'free'],
            ['name' => 'Adventure Works', 'slug' => 'demo-adventure', 'status' => TenantStatus::Deactivated, 'plan' => 'pro'],
            ['name' => 'Tailspin', 'slug' => 'demo-tailspin', 'status' => TenantStatus::Archived, 'plan' => 'free'],
        ];
    }

    /**
     * Create or update a verified demo user and their personal team.
     */
    private function ensureUser(string $name, string $email, string $password, bool $withPersonalTeam = true): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        if ($user->exists && ! $user->is_demo) {
            throw new RuntimeException('Demo seeding refused to overwrite a non-demo user: '.$email);
        }

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'is_demo' => true,
        ])->save();

        if ($withPersonalTeam) {
            $this->ensurePersonalTeam($user);
        } else {
            $personalTeam = $user->personalTeam();

            if ($personalTeam !== null && $personalTeam->is_demo) {
                $user->forceFill(['current_team_id' => null])->save();
                $personalTeam->forceDelete();
            }
        }

        return $user->fresh() ?? $user;
    }

    /**
     * Ensure the demo user has a personal team.
     */
    private function ensurePersonalTeam(User $user): Team
    {
        $personalTeam = $user->personalTeam();

        if ($personalTeam !== null) {
            if (! $personalTeam->is_demo) {
                $personalTeam->forceFill(['is_demo' => true])->save();
            }

            return $personalTeam;
        }

        $personalTeam = $this->createTeam->handle($user, $user->name."'s Team", isPersonal: true);
        $personalTeam->forceFill(['is_demo' => true])->save();

        return $personalTeam;
    }

    /**
     * Create or update a demo organization and its owner, admin, and member.
     */
    private function ensureOrganization(
        string $name,
        string $slug,
        TenantStatus $status,
        string $planSlug,
        User $owner,
        User $admin,
        User $member,
    ): Team {
        $planId = Plan::query()->where('slug', $planSlug)->value('id');

        if ($planId === null) {
            throw new RuntimeException('Demo seeding requires the '.$planSlug.' plan.');
        }

        $team = Team::withTrashed()->firstOrNew(['slug' => $slug]);

        if ($team->exists && ! $team->is_demo) {
            throw new RuntimeException('Demo seeding refused to overwrite a non-demo team: '.$slug);
        }

        if ($team->trashed()) {
            $team->restore();
        }

        $team->forceFill([
            'name' => $name,
            'slug' => $slug,
            'is_personal' => false,
            'is_demo' => true,
            'status' => $status,
            'plan_id' => $planId,
        ])->save();

        if ($team->slug !== $slug) {
            $team->forceFill(['slug' => $slug])->save();
        }

        $this->ensureMembership($team, $owner, TeamRole::Owner);
        $this->ensureMembership($team, $admin, TeamRole::Admin);
        $this->ensureMembership($team, $member, TeamRole::Member);
        $this->ensureDefaultBranch($team, [$owner, $admin, $member]);

        return $team->fresh() ?? $team;
    }

    /**
     * Attach or update a demo membership.
     */
    private function ensureMembership(Team $team, User $user, TeamRole $role): void
    {
        $team->memberships()->withoutTenantScope()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'role' => $role,
                'status' => MembershipStatus::Active,
            ],
        );
    }

    /**
     * Ensure the demo team has a default branch that includes its members.
     *
     * @param  list<User>  $members
     */
    private function ensureDefaultBranch(Team $team, array $members): void
    {
        $branch = $team->branches()
            ->withoutTenantScope()
            ->where('is_default', true)
            ->first();

        if ($branch === null) {
            $branch = $this->createBranch->handle($team, 'Main', isDefault: true, members: $members);

            return;
        }

        foreach ($members as $member) {
            $branch->members()->syncWithoutDetaching([
                $member->id => ['team_id' => $team->id],
            ]);
        }
    }
}
