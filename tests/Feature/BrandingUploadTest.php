<?php

use App\Enums\TeamRole;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function brandingWorkspaceOwner(): array
{
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    return [$owner, $team];
}

function disguisedUpload(string $name, string $contents, string $mime): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'brand');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, $mime, null, true);
}

test('guests cannot upload central logos', function () {
    Storage::fake('public');

    $this
        ->post(route('platform.branding.store', ['asset' => 'logo-light']), [
            'file' => UploadedFile::fake()->image('logo.png', 64, 64),
        ])
        ->assertRedirect(route('login'));
});

test('tenant users cannot upload central logos', function () {
    Storage::fake('public');
    [$owner] = brandingWorkspaceOwner();
    ProductSetting::factory()->create();

    $this
        ->actingAs($owner)
        ->post(route('platform.branding.store', ['asset' => 'logo-light']), [
            'file' => UploadedFile::fake()->image('logo.png', 64, 64),
        ])
        ->assertNotFound();
});

test('platform admins can upload a valid png logo', function () {
    Storage::fake('public');
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->post(route('platform.branding.store', ['asset' => 'logo-light']), [
            'file' => UploadedFile::fake()->image('logo.png', 80, 80),
        ])
        ->assertRedirect(route('platform.settings', ['tab' => 'general']));

    $settings = ProductSetting::query()->first();

    expect($settings?->logo_light_path)->toStartWith('branding/central/')
        ->and($settings?->logo_light_path)->not->toContain('logo.png');

    Storage::disk('public')->assertExists($settings->logo_light_path);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.branding.updated',
    ]);
});

test('svg php and html files disguised as images are rejected', function (string $name, string $contents, string $mime) {
    Storage::fake('public');
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.settings', ['tab' => 'general']))
        ->post(route('platform.branding.store', ['asset' => 'logo-light']), [
            'file' => disguisedUpload($name, $contents, $mime),
        ])
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors('file');

    expect(ProductSetting::query()->first()?->logo_light_path)->toBeNull();
})->with([
    'svg' => ['logo.png', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'image/svg+xml'],
    'php' => ['logo.png', '<?php echo "owned";', 'image/png'],
    'html' => ['logo.png', '<!DOCTYPE html><html><body>hi</body></html>', 'text/html'],
]);

test('removing a central logo restores the fallback', function () {
    Storage::fake('public');
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->post(route('platform.branding.store', ['asset' => 'favicon']), [
            'file' => UploadedFile::fake()->image('icon.png', 32, 32),
        ])
        ->assertRedirect();

    $this
        ->actingAs($admin)
        ->delete(route('platform.branding.destroy', ['asset' => 'favicon']))
        ->assertRedirect(route('platform.settings', ['tab' => 'general']));

    expect(ProductSetting::query()->first()?->favicon_path)->toBeNull();

    $this
        ->get(route('home'))
        ->assertOk()
        ->assertSee('/favicon.svg', false)
        ->assertDontSee('laravel.com', false);
});

test('the document favicon is not the laravel default', function () {
    $this
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('laravel.com', false)
        ->assertSee('/favicon.svg', false);

    expect(file_get_contents(public_path('favicon.svg')))
        ->not->toContain('#FF2D20');
});

test('workspace a cannot change workspace b logo', function () {
    Storage::fake('public');
    [$ownerA, $teamA] = brandingWorkspaceOwner();
    [, $teamB] = brandingWorkspaceOwner();

    $this
        ->actingAs($ownerA)
        ->post(route('team-settings.logo.store', $teamB), [
            'file' => UploadedFile::fake()->image('logo.png', 64, 64),
        ])
        ->assertForbidden();

    expect($teamB->fresh()->logo_path)->toBeNull()
        ->and($teamA->fresh()->logo_path)->toBeNull();
});

test('workspace owners can upload and remove a workspace logo', function () {
    Storage::fake('public');
    [$owner, $team] = brandingWorkspaceOwner();

    $this
        ->actingAs($owner)
        ->post(route('team-settings.logo.store', $team), [
            'file' => UploadedFile::fake()->image('workspace.png', 64, 64),
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'appearance']));

    $team->refresh();

    expect($team->logo_path)->toStartWith('branding/workspaces/'.$team->id.'/');

    $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentTeam.logoUrl', route('branding.workspace', ['team' => $team->id]))
            ->has('app.logoUrl')
            ->has('app.faviconUrl'));

    $this
        ->actingAs($owner)
        ->delete(route('team-settings.logo.destroy', $team))
        ->assertRedirect();

    expect($team->fresh()->logo_path)->toBeNull();
});
