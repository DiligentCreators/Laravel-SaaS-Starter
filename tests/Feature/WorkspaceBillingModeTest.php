<?php

use App\Billing\GenerateWorkspaceInvoice;
use App\Enums\TeamRole;
use App\Models\Invoice;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;

function billingSettings(string $mode, int $workspacePrice, array $modulePrices): ProductSetting
{
    return ProductSetting::factory()->create([
        'billing_mode' => $mode,
        'workspace_price_minor' => $workspacePrice,
        'module_prices' => $modulePrices,
        'billing_currency' => 'usd',
    ]);
}

test('per workspace billing invoices a single workspace line', function () {
    billingSettings('per_workspace', 3000, ['billing' => 700, 'files' => 400]);
    $team = Team::factory()->create(['name' => 'Acme']);

    $invoice = app(GenerateWorkspaceInvoice::class)->handle($team);

    expect($invoice)->not->toBeNull()
        ->and($invoice->billing_mode->value)->toBe('per_workspace')
        ->and($invoice->currency)->toBe('usd')
        ->and($invoice->total_minor)->toBe(3000)
        ->and($invoice->lines)->toHaveCount(1)
        ->and($invoice->lines->first()?->type)->toBe('workspace')
        ->and($invoice->lines->first()?->amount_minor)->toBe(3000);
});

test('per module billing invoices each enabled module', function () {
    billingSettings('per_module', 3000, [
        'billing' => 700,
        'files' => 400,
        'branches' => 0,
        'notifications' => 0,
        'audit' => 0,
        'api' => 0,
    ]);
    $team = Team::factory()->create();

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

    $invoice = app(GenerateWorkspaceInvoice::class)->handle($team->fresh());
    expect($invoice)->not->toBeNull();
    $moduleKeys = $invoice->lines->pluck('module_key')->filter()->values()->all();

    expect($invoice->billing_mode->value)->toBe('per_module')
        ->and($invoice->lines->every(fn ($line) => $line->type === 'module'))->toBeTrue()
        ->and($moduleKeys)->toContain('billing')
        ->and($moduleKeys)->toContain('files')
        ->and($moduleKeys)->not->toContain('branches')
        ->and($invoice->total_minor)->toBe(1100);
});

test('hybrid billing invoices the workspace base and enabled modules', function () {
    billingSettings('hybrid', 2000, [
        'billing' => 500,
        'files' => 250,
        'branches' => 0,
        'notifications' => 0,
        'audit' => 0,
        'api' => 0,
    ]);
    $team = Team::factory()->create(['name' => 'Northwind']);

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

    $invoice = app(GenerateWorkspaceInvoice::class)->handle($team->fresh());

    expect($invoice)->not->toBeNull()
        ->and($invoice->billing_mode->value)->toBe('hybrid')
        ->and($invoice->lines->firstWhere('type', 'workspace')?->amount_minor)->toBe(2000)
        ->and($invoice->total_minor)->toBe(2750);
});

test('workspace billing page shows invoices for each active billing mode', function (string $mode) {
    billingSettings($mode, 2000, [
        'billing' => 500,
        'files' => 250,
    ]);
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $invoice = app(GenerateWorkspaceInvoice::class)->handle($team);

    expect($invoice)->not->toBeNull();

    $this
        ->actingAs($owner)
        ->get(route('billing.show', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('billing/show')
            ->where('billingMode', $mode)
            ->where('preview.mode', $mode)
            ->has('invoices', 1)
            ->where('invoices.0.number', $invoice->number)
            ->where('invoices.0.billingMode', $mode)
            ->has('subscription'));
})->with(['per_workspace', 'per_module', 'hybrid']);

test('workspace billing page does not show another workspace invoices', function () {
    billingSettings('per_workspace', 3000, []);
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $other = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    Invoice::factory()->create(['team_id' => $other->id]);
    app(GenerateWorkspaceInvoice::class)->handle($team);

    $this
        ->actingAs($owner)
        ->get(route('billing.show', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('invoices', 1));
});
