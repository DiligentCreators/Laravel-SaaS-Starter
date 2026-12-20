<?php

use App\Enums\TeamRole;
use App\Models\StoredFile;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('team members can upload a private file', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $file = UploadedFile::fake()->create('notes.txt', 12, 'text/plain');

    $this
        ->actingAs($owner)
        ->post(route('files.store', $team), [
            'file' => $file,
        ])
        ->assertRedirect(route('files.index', $team));

    $stored = StoredFile::query()->first();

    expect($stored)->not->toBeNull()
        ->and($stored->team_id)->toBe($team->id)
        ->and($stored->name)->toBe('notes.txt')
        ->and($stored->path)->toStartWith('tenants/'.$team->id.'/files/');

    Storage::disk('local')->assertExists($stored->path);

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team->id,
        'action' => 'file.uploaded',
    ]);
});

test('team members can view team files', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    StoredFile::factory()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'name' => 'contract.pdf',
        'path' => 'tenants/'.$team->id.'/files/contract.pdf',
    ]);

    $this
        ->actingAs($owner)
        ->get(route('files.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('files/index')
            ->has('files', 1)
            ->where('files.0.name', 'contract.pdf'));
});

test('invalid uploads are rejected', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->from(route('files.index', $team))
        ->post(route('files.store', $team), [
            'file' => UploadedFile::fake()->create('malware.exe', 12, 'application/octet-stream'),
        ])
        ->assertRedirect(route('files.index', $team))
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('stored_files', 0);
});

test('members cannot download another team file', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherOwner = User::factory()->create();
    $otherTeam = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $path = 'tenants/'.$otherTeam->id.'/files/secret.txt';
    Storage::disk('local')->put($path, 'secret');

    $file = StoredFile::factory()->create([
        'team_id' => $otherTeam->id,
        'user_id' => $otherOwner->id,
        'name' => 'secret.txt',
        'path' => $path,
    ]);

    $this
        ->actingAs($owner)
        ->get(route('files.download', [$team, $file]))
        ->assertNotFound();
});

test('team members can download their team file', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $path = 'tenants/'.$team->id.'/files/notes.txt';
    Storage::disk('local')->put($path, 'hello');

    $file = StoredFile::factory()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'name' => 'notes.txt',
        'path' => $path,
    ]);

    $this
        ->actingAs($owner)
        ->get(route('files.download', [$team, $file]))
        ->assertOk()
        ->assertDownload('notes.txt');
});

test('guests are redirected to login from files', function () {
    $team = Team::factory()->create();

    $this
        ->get(route('files.index', $team))
        ->assertRedirect(route('login'));
});
