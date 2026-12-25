<?php

use App\Mail\ApplyMailSettings;
use App\Models\MailSetting;
use App\Models\ProductSetting;
use App\Models\User;
use App\Models\WebPushSetting;
use App\Product\ApplyProductSettings;
use App\Settings\RuntimeSettingsCache;
use App\WebPush\ApplyWebPushSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('runtime settings are cached after the first successful read', function () {
    MailSetting::factory()->create();
    ProductSetting::factory()->create();
    WebPushSetting::factory()->configured()->create();

    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)->followingRedirects()->get(route('platform.mail.edit'))->assertOk();

    expect(Cache::has(RuntimeSettingsCache::MAIL))->toBeTrue()
        ->and(Cache::has(RuntimeSettingsCache::PRODUCT))->toBeTrue()
        ->and(Cache::has(RuntimeSettingsCache::WEB_PUSH))->toBeTrue();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($admin)->followingRedirects()->get(route('platform.product.edit'))->assertOk();

    $queries = collect(DB::getQueryLog())->pluck('query')->implode(' ');

    expect($queries)->not->toContain('mail_settings')
        ->and($queries)->not->toContain('product_settings')
        ->and($queries)->not->toContain('web_push_settings');
});

test('saving mail settings clears the mail settings cache', function () {
    $admin = User::factory()->platformAdmin()->create();
    MailSetting::factory()->create();

    app(ApplyMailSettings::class)->apply();

    expect(Cache::has(RuntimeSettingsCache::MAIL))->toBeTrue();

    $this
        ->actingAs($admin)
        ->put(route('platform.mail.update'), [
            'mailer' => 'log',
            'delivery' => 'request',
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    expect(MailSetting::query()->first()?->from_address)->toBe('mail@example.com');
});

test('factory created settings are visible after a cached miss', function () {
    app(ApplyMailSettings::class)->apply();
    app(ApplyProductSettings::class)->apply();
    app(ApplyWebPushSettings::class)->apply();

    MailSetting::factory()->postmark()->create([
        'from_address' => 'cached@example.com',
        'from_name' => 'Cached SaaS',
    ]);
    ProductSetting::factory()->create([
        'product_name' => 'Cached Product',
    ]);
    WebPushSetting::factory()->configured()->create();

    app(ApplyMailSettings::class)->apply();
    app(ApplyProductSettings::class)->apply();
    app(ApplyWebPushSettings::class)->apply();

    expect(config('mail.from.address'))->toBe('cached@example.com')
        ->and(config('product.name'))->toBe('Cached Product')
        ->and(config('webpush.enabled'))->toBeTrue();
});

test('runtime settings boot when the database cache table is missing', function () {
    ProductSetting::factory()->create([
        'product_name' => 'Install Product',
    ]);

    config(['cache.default' => 'database']);
    Schema::drop('cache');
    Schema::dropIfExists('cache_locks');

    app(ApplyProductSettings::class)->apply();

    expect(config('product.name'))->toBe('Install Product');
});
