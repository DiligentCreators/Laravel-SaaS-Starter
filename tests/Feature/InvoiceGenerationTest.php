<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleManager;

test('rerunning invoice generation does not duplicate the period invoice', function () {
    ProductSetting::factory()->create([
        'billing_mode' => 'per_workspace',
        'workspace_price_minor' => 3000,
        'billing_currency' => 'usd',
    ]);
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    $this->actingAs($admin)->post(route('platform.billing.invoices'))->assertRedirect();
    $this->actingAs($admin)->post(route('platform.billing.invoices'))->assertRedirect();

    expect(Invoice::query()->withoutTenantScope()->where('team_id', $team->id)->count())->toBe(1);
});

test('invoice generation skips suspended demo and zero total workspaces', function () {
    ProductSetting::factory()->create([
        'billing_mode' => 'per_workspace',
        'workspace_price_minor' => 2500,
        'billing_currency' => 'usd',
    ]);
    $admin = User::factory()->platformAdmin()->create();
    $active = Team::factory()->create();
    $suspended = Team::factory()->suspended()->create();
    $demo = Team::factory()->create();
    $demo->forceFill(['is_demo' => true])->save();

    $this->actingAs($admin)->post(route('platform.billing.invoices'))->assertRedirect();

    expect(Invoice::query()->withoutTenantScope()->where('team_id', $active->id)->exists())->toBeTrue()
        ->and(Invoice::query()->withoutTenantScope()->where('team_id', $suspended->id)->exists())->toBeFalse()
        ->and(Invoice::query()->withoutTenantScope()->where('team_id', $demo->id)->exists())->toBeFalse();

    ProductSetting::query()->first()?->forceFill(['workspace_price_minor' => 0])->save();
    $zero = Team::factory()->create();

    $this->actingAs($admin)->post(route('platform.billing.invoices'))->assertRedirect();

    expect(Invoice::query()->withoutTenantScope()->where('team_id', $zero->id)->exists())->toBeFalse();
});

test('invoice period uniqueness is enforced per workspace', function () {
    ProductSetting::factory()->create([
        'billing_mode' => 'per_workspace',
        'workspace_price_minor' => 1800,
        'billing_currency' => 'usd',
    ]);
    $team = Team::factory()->create();

    Invoice::factory()->create([
        'team_id' => $team->id,
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'status' => InvoiceStatus::Open,
    ]);

    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)->post(route('platform.billing.invoices'))->assertRedirect();

    expect(Invoice::query()->withoutTenantScope()->where('team_id', $team->id)->count())->toBe(1);
});

test('workspace module toggles do not reduce per module charges', function () {
    ProductSetting::factory()->create([
        'billing_mode' => 'per_module',
        'workspace_price_minor' => 0,
        'module_prices' => [
            'billing' => 700,
            'files' => 400,
        ],
        'billing_currency' => 'usd',
    ]);
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $admin = User::factory()->platformAdmin()->create();

    app(ModuleManager::class)->syncTenantOverrides($team, [
        'billing' => true,
        'files' => true,
        'branches' => false,
        'notifications' => false,
        'audit' => false,
        'api' => false,
        'domains' => false,
        'socialite' => false,
        'sms' => false,
        'support' => false,
        'realtime' => false,
    ]);

    app(ModuleManager::class)->syncWorkspaceModules($team, [
        'billing' => false,
        'files' => true,
    ]);

    $this->actingAs($admin)->post(route('platform.billing.invoices'))->assertRedirect();

    $invoice = Invoice::query()->withoutTenantScope()->where('team_id', $team->id)->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice?->total_minor)->toBe(1100)
        ->and($invoice?->lines()->pluck('module_key')->all())->toContain('billing');
});

test('central disabling a module removes it from the invoice', function () {
    ProductSetting::factory()->create([
        'billing_mode' => 'per_module',
        'workspace_price_minor' => 0,
        'module_prices' => [
            'billing' => 700,
            'files' => 400,
        ],
        'billing_currency' => 'usd',
    ]);
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $admin = User::factory()->platformAdmin()->create();

    app(ModuleManager::class)->syncTenantOverrides($team, [
        'billing' => false,
        'files' => true,
        'branches' => false,
        'notifications' => false,
        'audit' => false,
        'api' => false,
        'domains' => false,
        'socialite' => false,
        'sms' => false,
        'support' => false,
        'realtime' => false,
    ]);

    $this->actingAs($admin)->post(route('platform.billing.invoices'))->assertRedirect();

    $invoice = Invoice::query()->withoutTenantScope()->where('team_id', $team->id)->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice?->total_minor)->toBe(400)
        ->and($invoice?->lines()->pluck('module_key')->all())->not->toContain('billing');
});
