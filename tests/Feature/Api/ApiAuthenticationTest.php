<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

test('credentials can be exchanged for an api token', function () {
    $user = User::factory()->create();

    $response = $this->postJson('/api/v1/tokens', [
        'email' => $user->email,
        'password' => 'password',
        'token_name' => 'CLI',
        'abilities' => ['user:read'],
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('abilities.0', 'user:read')
        ->assertJsonStructure(['token', 'abilities', 'expires_at']);

    expect($user->tokens()->count())->toBe(1);
});

test('token issuance rejects invalid credentials', function () {
    $user = User::factory()->create();

    $this
        ->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'token_name' => 'CLI',
            'abilities' => ['user:read'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email'])
        ->assertJsonPath('errors.email.0', 'The provided credentials are incorrect.');
});

test('token issuance requires a token name and abilities', function () {
    $this
        ->postJson('/api/v1/tokens', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'token_name', 'abilities']);
});

test('unverified users cannot issue an api token', function () {
    $user = User::factory()->unverified()->create();

    $this
        ->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'password',
            'token_name' => 'CLI',
            'abilities' => ['user:read'],
        ])
        ->assertForbidden();
});

test('users with two factor authentication must provide a valid code', function () {
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this
        ->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'password',
            'token_name' => 'CLI',
            'abilities' => ['user:read'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['two_factor_code']);

    $this
        ->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'password',
            'token_name' => 'CLI',
            'abilities' => ['user:read'],
            'two_factor_code' => (new Google2FA)->getCurrentOtp($secret),
        ])
        ->assertCreated();
});

test('authenticated api requests require a bearer token', function () {
    $this
        ->getJson('/api/v1/user')
        ->assertUnauthorized();
});

test('a token can read the authenticated user when it has the user ability', function () {
    $user = User::factory()->create();
    $token = $user->createToken('CLI', ['user:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);
});

test('a token without the user ability cannot read the authenticated user', function () {
    $user = User::factory()->create();
    $token = $user->createToken('CLI', ['teams:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/user')
        ->assertForbidden();
});

test('the current api token can be revoked', function () {
    $user = User::factory()->create();
    $token = $user->createToken('CLI', ['user:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->deleteJson('/api/v1/token')
        ->assertNoContent();

    $this->app['auth']->forgetGuards();

    $this
        ->withToken($token)
        ->getJson('/api/v1/user')
        ->assertUnauthorized();
});

test('expired api tokens are rejected', function () {
    $user = User::factory()->create();
    $token = $user->createToken('CLI', ['user:read'], now()->subMinute())->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/user')
        ->assertUnauthorized();
});

test('token issuance is rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::clear('api-tokens');

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'token_name' => 'CLI',
            'abilities' => ['user:read'],
        ])->assertUnprocessable();
    }

    $this
        ->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'token_name' => 'CLI',
            'abilities' => ['user:read'],
        ])
        ->assertStatus(429);
});
