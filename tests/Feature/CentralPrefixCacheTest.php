<?php

use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Teams\MemberSuspended;
use App\Product\ApplyProductSettings;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;

afterEach(function () {
    Artisan::call('route:clear');

    $cached = base_path('bootstrap/cache/routes-v7.php');

    if (is_file($cached)) {
        unlink($cached);
    }
});

test('cached routes keep central reachable after a prefix rename', function () {
    try {
        $this->artisan('route:cache')->assertSuccessful();

        expect(is_file(base_path('bootstrap/cache/routes-v7.php')))->toBeTrue();

        $this->refreshApplication();
        $this->withoutVite();
        $this->artisan('migrate');

        $admin = User::factory()->platformAdmin()->create();
        ProductSetting::factory()->create();

        $this
            ->actingAs($admin)
            ->get('/platform')
            ->assertOk();

        ProductSetting::query()->first()?->forceFill([
            'central_prefix' => 'backoffice',
            'previous_central_prefixes' => ['platform'],
        ])->save();

        app(ApplyProductSettings::class)->apply();

        $this
            ->actingAs($admin)
            ->get('/backoffice')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('platform/overview')
                ->where('central.prefix', 'backoffice'));

        $this
            ->actingAs($admin)
            ->get('/platform')
            ->assertRedirect('/backoffice')
            ->assertStatus(302);
    } finally {
        Artisan::call('route:clear');

        $cached = base_path('bootstrap/cache/routes-v7.php');

        if (is_file($cached)) {
            unlink($cached);
        }
    }
});

test('tenant module pages still resolve when the central prefix pattern is generic', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $this
        ->actingAs($user)
        ->get(route('workspace-modules.edit', $team))
        ->assertOk();
});

test('cached routes still serve non central urls that match the generic prefix pattern', function () {
    try {
        $this->artisan('route:cache')->assertSuccessful();

        expect(is_file(base_path('bootstrap/cache/routes-v7.php')))->toBeTrue();

        $this->refreshApplication();
        $this->withoutVite();
        $this->artisan('migrate');

        $user = User::factory()->create();
        $unverified = User::factory()->unverified()->create();
        $team = Team::factory()->create();
        $user->notify(new MemberSuspended($team));
        $notification = $user->notifications()->first();

        $this
            ->actingAs($user)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('notifications/index'));

        $this
            ->actingAs($user)
            ->from('/notifications')
            ->post('/notifications/'.$notification->id.'/read')
            ->assertRedirect('/notifications');

        expect($notification->fresh()->read_at)->not->toBeNull();

        auth()->logout();

        $this
            ->get('/notifications')
            ->assertRedirect(route('login'));

        $this
            ->actingAs($unverified)
            ->get('/settings/appearance')
            ->assertRedirect(route('verification.notice'));

        auth()->logout();

        $this
            ->get('/unknown-segment')
            ->assertNotFound();
    } finally {
        Artisan::call('route:clear');

        $cached = base_path('bootstrap/cache/routes-v7.php');

        if (is_file($cached)) {
            unlink($cached);
        }
    }
});
