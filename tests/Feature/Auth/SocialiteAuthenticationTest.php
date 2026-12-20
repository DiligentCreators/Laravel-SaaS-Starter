<?php

use App\Models\SocialAccount;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    config([
        'product.modules.socialite' => true,
        'services.github.client_id' => 'github-client',
        'services.github.client_secret' => 'github-secret',
        'services.github.redirect' => 'http://localhost/auth/github/callback',
    ]);
});

test('social login routes are unavailable when the module is disabled', function () {
    config(['product.modules.socialite' => false]);

    $this->get(route('socialite.redirect', 'github'))->assertNotFound();
});

test('unconfigured providers are unavailable', function () {
    $this->get(route('socialite.redirect', 'google'))->assertNotFound();
});

test('existing users can sign in with a linked social account', function () {
    $user = User::factory()->create([
        'email' => 'jason@example.com',
    ]);

    SocialAccount::factory()->create([
        'user_id' => $user->id,
        'provider' => 'github',
        'provider_id' => 'github-123',
    ]);

    Socialite::fake('github', SocialiteUser::fake([
        'id' => 'github-123',
        'name' => 'Jason Beggs',
        'email' => 'jason@example.com',
    ]));

    $this->get(route('socialite.callback', 'github'))
        ->assertRedirect('/'.$user->fresh()->currentTeam->slug.'/dashboard');

    $this->assertAuthenticatedAs($user);
});

test('existing users can link a social account by email', function () {
    $user = User::factory()->create([
        'email' => 'jason@example.com',
    ]);

    Socialite::fake('github', SocialiteUser::fake([
        'id' => 'github-123',
        'name' => 'Jason Beggs',
        'email' => 'jason@example.com',
    ]));

    $this->get(route('socialite.callback', 'github'))
        ->assertRedirect('/'.$user->fresh()->currentTeam->slug.'/dashboard');

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('social_accounts', [
        'user_id' => $user->id,
        'provider' => 'github',
        'provider_id' => 'github-123',
    ]);
});

test('new users can register through a social provider', function () {
    Socialite::fake('github', SocialiteUser::fake([
        'id' => 'github-456',
        'name' => 'New Social User',
        'email' => 'new-social@example.com',
    ]));

    $this->get(route('socialite.callback', 'github'))->assertRedirect();

    $user = User::query()->where('email', 'new-social@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull();

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('social_accounts', [
        'user_id' => $user->id,
        'provider' => 'github',
        'provider_id' => 'github-456',
    ]);
});

test('social sign in requires an email address', function () {
    Socialite::fake('github', SocialiteUser::fake([
        'id' => 'github-789',
        'name' => 'No Email',
        'email' => null,
    ]));

    $this->get(route('socialite.callback', 'github'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('social sign in still requires two factor authentication', function () {
    $user = User::factory()->withTwoFactor()->create([
        'email' => 'jason@example.com',
    ]);

    Socialite::fake('github', SocialiteUser::fake([
        'id' => 'github-123',
        'name' => 'Jason Beggs',
        'email' => 'jason@example.com',
    ]));

    $this->get(route('socialite.callback', 'github'))
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id);

    $this->assertGuest();
});
