<?php

use App\Models\Membership;
use App\Models\Scopes\TenantScope;
use App\Models\Team;
use App\Permissions\WorkspaceRoleManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seed team-scoped roles and sync existing memberships.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('teams') || ! Schema::hasTable('team_members')) {
            return;
        }

        $manager = app(WorkspaceRoleManager::class);

        Team::query()->orderBy('id')->each(function (Team $team) use ($manager): void {
            $manager->ensureForTeam($team);
        });

        Membership::query()
            ->withoutGlobalScope(TenantScope::class)
            ->orderBy('id')
            ->each(function (Membership $membership) use ($manager): void {
                $manager->syncMembership($membership);
            });
    }

    /**
     * Roles stay in place; the permission tables migration drops them.
     */
    public function down(): void
    {
        //
    }
};
