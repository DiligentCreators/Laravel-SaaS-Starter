<?php

use App\Mail\ContactMessageMail;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can view the public pages', function (string $route, string $component) {
    $this
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->has('product')
            ->where('auth.user', null));
})->with([
    ['home', 'welcome'],
    ['privacy', 'privacy'],
    ['terms', 'terms'],
    ['contact', 'contact'],
]);

test('authenticated tenant users can view the public pages', function (string $route, string $component) {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('auth.user.id', $user->id));
})->with([
    ['home', 'welcome'],
    ['privacy', 'privacy'],
    ['terms', 'terms'],
    ['contact', 'contact'],
]);

test('platform admins can view the public pages', function (string $route, string $component) {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('isPlatformAdmin', true)
            ->where('shell', 'public')
            ->where('navigation.showWorkspaceSwitcher', false));
})->with([
    ['home', 'welcome'],
    ['privacy', 'privacy'],
    ['terms', 'terms'],
    ['contact', 'contact'],
]);

test('public page routes are not captured by a tenant slug', function () {
    Team::factory()->create(['slug' => 'privacy']);
    Team::factory()->create(['slug' => 'terms']);
    Team::factory()->create(['slug' => 'contact']);

    $this->get('/privacy')->assertOk()->assertInertia(fn (Assert $page) => $page->component('privacy'));
    $this->get('/terms')->assertOk()->assertInertia(fn (Assert $page) => $page->component('terms'));
    $this->get('/contact')->assertOk()->assertInertia(fn (Assert $page) => $page->component('contact'));
});

test('the contact form rejects invalid input', function () {
    $this
        ->from(route('contact'))
        ->post(route('contact.store'), [])
        ->assertRedirect(route('contact'))
        ->assertSessionHasErrors([
            'name' => 'Enter your name.',
            'email' => 'Enter your email address.',
            'subject' => 'Enter a subject.',
            'message' => 'Enter a message.',
        ]);
});

test('the contact form rejects values that are too long', function () {
    $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => str_repeat('a', 121),
            'email' => 'ada@example.com',
            'subject' => str_repeat('b', 121),
            'message' => str_repeat('c', 5001),
        ])
        ->assertRedirect(route('contact'))
        ->assertSessionHasErrors(['name', 'subject', 'message']);
});

test('the contact form rejects an invalid email address', function () {
    $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'not-an-email',
            'subject' => 'Hello',
            'message' => 'I would like a demo.',
        ])
        ->assertRedirect(route('contact'))
        ->assertSessionHasErrors([
            'email' => 'Enter a valid email address.',
        ]);
});

test('the contact form sends mail when a support address is configured', function () {
    Mail::fake();
    config(['product.support.address' => 'support@example.com']);

    $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'subject' => 'Need a walkthrough',
            'message' => 'Please send the onboarding notes.',
        ])
        ->assertRedirect(route('contact'));

    Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) {
        return $mail->hasTo('support@example.com')
            && $mail->senderEmail === 'ada@example.com'
            && $mail->contactSubject === 'Need a walkthrough';
    });
});

test('the contact form accepts a message when no support address is configured', function () {
    Mail::fake();
    config(['product.support.address' => null]);

    $this
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'subject' => 'Need a walkthrough',
            'message' => 'Please send the onboarding notes.',
        ])
        ->assertRedirect(route('contact'));

    Mail::assertNothingSent();
});

test('authenticated users can submit the contact form', function () {
    Mail::fake();
    config(['product.support.address' => 'support@example.com']);
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => $user->name,
            'email' => $user->email,
            'subject' => 'Billing question',
            'message' => 'How do seats work?',
        ])
        ->assertRedirect(route('contact'));

    Mail::assertSent(ContactMessageMail::class);
});

test('the contact form is throttled', function () {
    Mail::fake();
    config(['product.support.address' => 'support@example.com']);

    $payload = [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'subject' => 'Need a walkthrough',
        'message' => 'Please send the onboarding notes.',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('contact.store'), $payload)->assertRedirect();
    }

    $this->post(route('contact.store'), $payload)->assertStatus(429);
});

test('the contact mail escapes html in the message body', function () {
    $mail = new ContactMessageMail(
        'Ada <script>alert(1)</script>',
        'ada@example.com',
        'Hello',
        '<script>alert(1)</script>',
    );

    $html = $mail->render();

    expect($html)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');
});
