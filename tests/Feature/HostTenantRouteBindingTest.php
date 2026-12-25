<?php

use App\Enums\TeamRole;
use App\Models\Branch;
use App\Models\EmailLog;
use App\Models\ProductSetting;
use App\Models\Role;
use App\Models\StoredFile;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Models\User;
use App\Product\ApplyProductSettings;
use Illuminate\Support\Facades\Storage;

function bindSubdomainTenant(): array
{
    ProductSetting::factory()->withOptionalModules()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    return [$owner, $team];
}

test('subdomain file download binds the host tenant before the file parameter', function () {
    Storage::fake('local');
    [$owner, $team] = bindSubdomainTenant();

    $path = 'tenants/'.$team->id.'/files/notes.txt';
    Storage::disk('local')->put($path, 'notes');

    $file = StoredFile::factory()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'name' => 'notes.txt',
        'path' => $path,
    ]);

    $this
        ->actingAs($owner)
        ->get('http://acme.saas.test/files/'.$file->id.'/download')
        ->assertOk();
});

test('subdomain branch show binds the host tenant before the branch parameter', function () {
    [$owner, $team] = bindSubdomainTenant();
    $branch = Branch::factory()->create(['team_id' => $team->id]);
    $branch->members()->attach($owner, ['team_id' => $team->id]);

    $this
        ->actingAs($owner)
        ->get('http://acme.saas.test/branches/'.$branch->slug)
        ->assertOk();
});

test('subdomain role pages bind the host tenant before the role parameter', function () {
    [$owner, $team] = bindSubdomainTenant();
    $role = Role::query()->where('team_id', $team->id)->where('name', 'Admin')->firstOrFail();

    $this
        ->actingAs($owner)
        ->get('http://acme.saas.test/roles?role='.$role->id)
        ->assertOk();

    $this
        ->actingAs($owner)
        ->put('http://acme.saas.test/roles/'.$role->id.'/permissions', [
            'permissions' => ['members.view'],
        ])
        ->assertRedirect();
});

test('subdomain domain verify binds the host tenant before the domain parameter', function () {
    [$owner, $team] = bindSubdomainTenant();
    $domain = TenantDomain::factory()->verified()->create([
        'team_id' => $team->id,
        'hostname' => 'app.acme.test',
    ]);

    $this
        ->actingAs($owner)
        ->post('http://acme.saas.test/domains/'.$domain->id.'/verify')
        ->assertRedirect();
});

test('subdomain email log show binds the host tenant before the email log parameter', function () {
    [$owner, $team] = bindSubdomainTenant();
    $log = EmailLog::factory()->tenant($team)->create();

    $this
        ->actingAs($owner)
        ->get('http://acme.saas.test/email-logs/'.$log->id)
        ->assertOk();
});
