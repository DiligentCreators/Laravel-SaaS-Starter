<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Auth\VerifyEmail;
use App\Notifications\Teams\TenantOwnerWelcome;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view the create tenant form', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route('platform.tenants.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/tenants/create'));
});

test('platform admins can create a tenant with a new owner', function () {
    Notification::fake();

    $admin = User::factory()->platformAdmin()->create();
    $adminTeamId = $admin->current_team_id;

    $this
        ->actingAs($admin)
        ->post(route('platform.tenants.store'), [
            'name' => 'Northwind Traders',
            'slug' => 'northwind-traders',
            'owner_mode' => 'new',
            'owner_name' => 'Avery Owner',
            'owner_email' => 'avery.owner@example.com',
            'owner_password' => 'password',
            'owner_password_confirmation' => 'password',
            'send_welcome' => '1',
        ])
        ->assertRedirect();

    $team = Team::query()->where('slug', 'northwind-traders')->first();
    $owner = User::query()->where('email', 'avery.owner@example.com')->first();

    expect($team)->not->toBeNull()
        ->and($team?->is_personal)->toBeFalse()
        ->and($owner)->not->toBeNull()
        ->and($owner?->belongsToTeam($team))->toBeTrue()
        ->and($admin->fresh()->belongsToTeam($team))->toBeFalse()
        ->and($admin->fresh()->current_team_id)->toBe($adminTeamId)
        ->and($owner?->current_team_id)->toBe($team?->id);

    $this->assertDatabaseHas('team_members', [
        'team_id' => $team?->id,
        'user_id' => $owner?->id,
        'role' => TeamRole::Owner->value,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team?->id,
        'user_id' => $admin->id,
        'action' => 'platform.tenant.created',
    ]);

    Notification::assertSentTo($owner, TenantOwnerWelcome::class, function (TenantOwnerWelcome $notification) {
        $mail = $notification->toMail((object) []);

        return ! str_contains(strtolower(implode(' ', $mail->introLines)), 'password:');
    });
    Notification::assertSentTo($owner, VerifyEmail::class);
});

test('platform admins can create a tenant and link an existing owner', function () {
    Notification::fake();

    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create([
        'email' => 'existing.owner@example.com',
    ]);

    $this
        ->actingAs($admin)
        ->post(route('platform.tenants.store'), [
            'name' => 'Contoso',
            'owner_mode' => 'existing',
            'owner_email' => 'existing.owner@example.com',
            'send_welcome' => '0',
        ])
        ->assertRedirect();

    $team = Team::query()->where('name', 'Contoso')->first();

    expect($team)->not->toBeNull()
        ->and($owner->fresh()->belongsToTeam($team))->toBeTrue()
        ->and($admin->fresh()->belongsToTeam($team))->toBeFalse()
        ->and(User::query()->where('email', 'existing.owner@example.com')->count())->toBe(1);

    Notification::assertNothingSent();
});

test('creating a tenant as the platform admin owner does not add a second membership', function () {
    $admin = User::factory()->platformAdmin()->create([
        'email' => 'platform.owner@example.com',
    ]);

    $this
        ->actingAs($admin)
        ->post(route('platform.tenants.store'), [
            'name' => 'Admin Owned',
            'owner_mode' => 'existing',
            'owner_email' => 'platform.owner@example.com',
            'send_welcome' => '0',
        ])
        ->assertRedirect();

    $team = Team::query()->where('name', 'Admin Owned')->first();

    expect($admin->fresh()->belongsToTeam($team))->toBeTrue()
        ->and($team?->members()->count())->toBe(1);
});

test('duplicate tenant slugs fail validation', function () {
    $admin = User::factory()->platformAdmin()->create();
    Team::factory()->create(['slug' => 'taken-slug']);

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.create'))
        ->post(route('platform.tenants.store'), [
            'name' => 'Taken',
            'slug' => 'taken-slug',
            'owner_mode' => 'existing',
            'owner_email' => $admin->email,
            'send_welcome' => '0',
        ])
        ->assertRedirect(route('platform.tenants.create'))
        ->assertSessionHasErrors('slug');
});

test('invalid owner emails fail validation', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.create'))
        ->post(route('platform.tenants.store'), [
            'name' => 'Invalid Email',
            'owner_mode' => 'new',
            'owner_name' => 'Owner',
            'owner_email' => 'not-an-email',
            'owner_password' => 'password',
            'owner_password_confirmation' => 'password',
            'send_welcome' => '0',
        ])
        ->assertRedirect(route('platform.tenants.create'))
        ->assertSessionHasErrors('owner_email');
});

test('weak owner passwords fail validation', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.create'))
        ->post(route('platform.tenants.store'), [
            'name' => 'Weak Password',
            'owner_mode' => 'new',
            'owner_name' => 'Owner',
            'owner_email' => 'weak.owner@example.com',
            'owner_password' => 'short',
            'owner_password_confirmation' => 'short',
            'send_welcome' => '0',
        ])
        ->assertRedirect(route('platform.tenants.create'))
        ->assertSessionHasErrors('owner_password');
});

test('linking an unknown owner email fails validation', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.create'))
        ->post(route('platform.tenants.store'), [
            'name' => 'Missing Owner',
            'owner_mode' => 'existing',
            'owner_email' => 'missing.owner@example.com',
            'send_welcome' => '0',
        ])
        ->assertRedirect(route('platform.tenants.create'))
        ->assertSessionHasErrors('owner_email');
});

test('creating a new owner with an existing email fails validation', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create(['email' => 'taken.owner@example.com']);

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.create'))
        ->post(route('platform.tenants.store'), [
            'name' => 'Duplicate Owner',
            'owner_mode' => 'new',
            'owner_name' => 'Owner',
            'owner_email' => $owner->email,
            'owner_password' => 'password',
            'owner_password_confirmation' => 'password',
            'send_welcome' => '0',
        ])
        ->assertRedirect(route('platform.tenants.create'))
        ->assertSessionHasErrors('owner_email');
});

test('tenant users cannot create tenants', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.tenants.create'))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->post(route('platform.tenants.store'), [
            'name' => 'Blocked',
            'owner_mode' => 'existing',
            'owner_email' => $user->email,
            'send_welcome' => '0',
        ])
        ->assertForbidden();
});

test('guests are redirected to login from tenant creation', function () {
    $this
        ->get(route('platform.tenants.create'))
        ->assertRedirect(route('login'));
});
