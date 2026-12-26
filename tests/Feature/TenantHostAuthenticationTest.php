<?php

use App\Enums\TeamRole;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Models\User;
use App\Product\ApplyProductSettings;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;

/**
 * @return array{0: User, 1: Team, 2: string}
 */
function actingWorkspaceOnHost(string $mode): array
{
    ProductSetting::factory()->withOptionalModules()->create([
        'identification' => $mode,
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();
    config(['app.url' => 'http://saas.test']);

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    if ($mode === 'custom') {
        TenantDomain::factory()->verified()->create([
            'team_id' => $team->id,
            'hostname' => 'app.customer.test',
        ]);

        return [$owner, $team, 'http://app.customer.test'];
    }

    return [$owner, $team, 'http://acme.saas.test'];
}

test('login and logout succeed on a tenant host without leaving that host', function (string $mode) {
    [$owner, $team, $origin] = actingWorkspaceOnHost($mode);

    $tenantIdDuringLogin = 'unset';
    Event::listen(RequestHandled::class, function () use (&$tenantIdDuringLogin): void {
        $tenantIdDuringLogin = app(TenantContext::class)->id();
    });

    $this->get($origin.'/login')
        ->assertOk()
        ->assertHeaderMissing('Location');

    expect($tenantIdDuringLogin)->toBeNull();

    $login = $this->post($origin.'/login', [
        'email' => $owner->email,
        'password' => 'password',
    ]);

    $login->assertRedirect();
    $loginHost = parse_url((string) $login->headers->get('Location'), PHP_URL_HOST);
    expect($loginHost === null || $loginHost === parse_url($origin, PHP_URL_HOST))->toBeTrue();

    $this->assertAuthenticatedAs($owner);
    expect($tenantIdDuringLogin)->toBeNull();

    $logout = $this->post($origin.'/logout');
    $logout->assertRedirect();
    expect(parse_url((string) $logout->headers->get('Location'), PHP_URL_HOST))->not->toBe('saas.test');

    $this->assertGuest();
    expect($tenantIdDuringLogin)->toBeNull()
        ->and($team->slug)->toBe('acme');
})->with([
    'subdomain' => ['subdomain'],
    'custom domain' => ['custom'],
]);
