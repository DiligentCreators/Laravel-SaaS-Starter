<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('central overview includes subscription invoice plan and module analytics', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();
    Invoice::factory()->paid()->create([
        'team_id' => $team->id,
        'total_minor' => 4500,
    ]);
    Invoice::factory()->create([
        'team_id' => $team->id,
        'status' => InvoiceStatus::Open,
        'total_minor' => 2500,
    ]);
    Invoice::factory()->overdue()->create([
        'team_id' => $team->id,
        'total_minor' => 1500,
    ]);

    DB::table('subscriptions')->insert([
        'team_id' => $team->id,
        'type' => 'default',
        'stripe_id' => 'sub_test_active',
        'stripe_status' => 'active',
        'stripe_price' => 'price_test',
        'quantity' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('billing.subscriptions.active', 1)
            ->where('billing.subscriptions.statuses.active', 1)
            ->where('billing.invoices.total', 3)
            ->where('billing.invoices.paid', 1)
            ->where('billing.invoices.open', 1)
            ->where('billing.invoices.overdue', 1)
            ->where('billing.invoices.revenue_minor', 4500)
            ->has('billing.topPlans')
            ->has('billing.topModules')
            ->where('billing.invoices.revenue_minor', 4500));
});

test('platform admins can view billing analytics and save billing settings', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.billing.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'billing')
            ->has('billing.analytics')
            ->has('billing.modes', 3));

    $this
        ->actingAs($admin)
        ->put(route('platform.billing.update'), [
            'billing_mode' => 'hybrid',
            'workspace_price_minor' => 2000,
            'module_prices' => [
                'billing' => 500,
            ],
            'billing_currency' => 'usd',
        ])
        ->assertRedirect(route('platform.billing.index'));

    $settings = ProductSetting::query()->first();

    expect($settings?->billing_mode->value)->toBe('hybrid')
        ->and($settings?->workspace_price_minor)->toBe(2000)
        ->and($settings?->module_prices['billing'])->toBe(500);

    $this
        ->actingAs($admin)
        ->put(route('platform.billing.update'), [
            'billing_mode' => 'hybrid',
            'workspace_price' => '19.00',
            'prices_in_major' => '1',
            'module_prices' => [
                'billing' => '5.00',
            ],
            'billing_currency' => 'usd',
        ])
        ->assertRedirect(route('platform.billing.index'));

    $settings = ProductSetting::query()->first();

    expect($settings?->workspace_price_minor)->toBe(1900)
        ->and($settings?->module_prices['billing'])->toBe(500);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.billing.settings.updated',
    ]);
});

test('regular users cannot view central billing analytics', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.billing.index'))
        ->assertNotFound();
});
