<?php

use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('roles page selects the requested admin role instead of owner', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $adminRole = Role::query()->where('team_id', $team->id)->where('name', 'Admin')->firstOrFail();
    $ownerRole = Role::query()->where('team_id', $team->id)->where('name', 'Owner')->firstOrFail();

    $this
        ->actingAs($owner)
        ->get(route('roles.index', ['current_team' => $team, 'role' => $adminRole->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('roles/index')
            ->where('selectedRoleId', $adminRole->id)
            ->where('roles', function ($roles) use ($adminRole, $ownerRole) {
                $selected = collect($roles)->firstWhere('id', $adminRole->id);

                return is_array($selected)
                    && $selected['name'] === 'Admin'
                    && $selected['owner'] === false
                    && $adminRole->id !== $ownerRole->id;
            }));
});

test('roles page selects the requested member role instead of owner', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $memberRole = Role::query()->where('team_id', $team->id)->where('name', 'Member')->firstOrFail();

    $this
        ->actingAs($owner)
        ->get(route('roles.index', ['current_team' => $team, 'role' => $memberRole->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('roles/index')
            ->where('selectedRoleId', $memberRole->id)
            ->where('roles', function ($roles) use ($memberRole) {
                $selected = collect($roles)->firstWhere('id', $memberRole->id);

                return is_array($selected) && $selected['name'] === 'Member';
            }));
});
