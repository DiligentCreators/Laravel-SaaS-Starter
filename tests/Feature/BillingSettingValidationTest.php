<?php

use App\Models\ProductSetting;
use App\Models\User;

function billingPayload(array $overrides = []): array
{
    return [
        'billing_mode' => 'hybrid',
        'workspace_price_minor' => 2000,
        'module_prices' => [
            'billing' => 500,
        ],
        'billing_currency' => 'usd',
        ...$overrides,
    ];
}

test('billing settings reject decimal prices', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.billing.index'))
        ->put(route('platform.billing.update'), billingPayload([
            'workspace_price_minor' => '10.5',
        ]))
        ->assertRedirect(route('platform.billing.index'))
        ->assertSessionHasErrors([
            'workspace_price_minor' => 'Enter the workspace price as a whole number of minor units.',
        ]);
});

test('billing settings reject non numeric prices instead of coercing them to zero', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create(['workspace_price_minor' => 1500]);

    $this
        ->actingAs($admin)
        ->from(route('platform.billing.index'))
        ->put(route('platform.billing.update'), billingPayload([
            'workspace_price_minor' => 'abc',
        ]))
        ->assertRedirect(route('platform.billing.index'))
        ->assertSessionHasErrors('workspace_price_minor');

    expect(ProductSetting::query()->first()?->workspace_price_minor)->toBe(1500);
});

test('billing settings reject prices above the allowed maximum', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.billing.index'))
        ->put(route('platform.billing.update'), billingPayload([
            'workspace_price_minor' => 100_000_001,
        ]))
        ->assertRedirect(route('platform.billing.index'))
        ->assertSessionHasErrors([
            'workspace_price_minor' => 'The workspace price is too large.',
        ]);
});

test('billing settings reject currencies outside the iso 4217 allow list', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.billing.index'))
        ->put(route('platform.billing.update'), billingPayload([
            'billing_currency' => 'zzz',
        ]))
        ->assertRedirect(route('platform.billing.index'))
        ->assertSessionHasErrors([
            'billing_currency' => 'Enter a supported ISO 4217 currency code.',
        ]);
});
