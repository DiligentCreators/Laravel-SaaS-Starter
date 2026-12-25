<?php

use Illuminate\Support\Facades\File;

/**
 * @return list<string>
 */
function saasModuleScaffoldPaths(string $name = 'Reports'): array
{
    $key = str($name)->kebab()->toString();
    $table = str($name)->pluralStudly()->snake()->toString();

    return [
        app_path('Modules/'.$name.'/'.$name.'Module.php'),
        base_path('routes/modules/'.$key.'.php'),
        app_path('Http/Controllers/'.$name.'/'.$name.'Controller.php'),
        resource_path('js/pages/'.$key.'/index.tsx'),
        base_path('tests/Feature/'.$name.'/'.$name.'ModuleTest.php'),
        ...File::glob(database_path('migrations/*_create_'.$table.'_table.php')) ?: [],
    ];
}

function deleteSaasModuleScaffold(string $name = 'Reports'): void
{
    foreach (saasModuleScaffoldPaths($name) as $path) {
        if (File::exists($path) && ! str_ends_with($path, '.gitkeep')) {
            File::delete($path);
        }
    }

    File::deleteDirectory(app_path('Modules/'.$name));
    File::deleteDirectory(app_path('Http/Controllers/'.$name));
    File::deleteDirectory(resource_path('js/pages/'.str($name)->kebab()));
    File::deleteDirectory(base_path('tests/Feature/'.$name));
}

afterEach(function () {
    deleteSaasModuleScaffold();
});

test('make saas module creates the blueprint scaffold', function () {
    deleteSaasModuleScaffold();

    $this->artisan('make:saas-module', ['name' => 'Reports'])
        ->expectsOutputToContain('Created app/Modules/Reports/ReportsModule.php.')
        ->assertSuccessful();

    $module = app_path('Modules/Reports/ReportsModule.php');
    $routes = base_path('routes/modules/reports.php');
    $controller = app_path('Http/Controllers/Reports/ReportsController.php');
    $page = resource_path('js/pages/reports/index.tsx');
    $test = base_path('tests/Feature/Reports/ReportsModuleTest.php');
    $migrations = File::glob(database_path('migrations/*_create_reports_table.php')) ?: [];

    expect(File::exists($module))->toBeTrue()
        ->and(File::get($module))->toContain('class ReportsModule extends Module')
        ->and(File::get($module))->toContain("return 'reports';")
        ->and(File::get($module))->toContain('reports.view');

    expect(File::exists($routes))->toBeTrue()
        ->and(File::get($routes))->toContain("middleware('module:reports')")
        ->and(File::get($routes))->toContain("name('reports.index')");

    expect(File::exists($controller))->toBeTrue()
        ->and(File::get($controller))->toContain('class ReportsController')
        ->and(File::get($controller))->toContain("hasWorkspacePermission(\$current_team, 'reports.view')");

    expect($migrations)->not->toBeEmpty()
        ->and(File::get($migrations[0]))->toContain("Schema::create('reports'")
        ->and(File::get($migrations[0]))->toContain("foreignId('team_id')");

    expect(File::exists($page))->toBeTrue()
        ->and(File::get($page))->toContain('export default function ReportsIndex');

    expect(File::exists($test))->toBeTrue()
        ->and(File::get($test))->toContain("toBe('reports')");
});

test('make saas module does not overwrite existing files', function () {
    deleteSaasModuleScaffold();

    $this->artisan('make:saas-module', ['name' => 'Reports'])->assertSuccessful();

    $module = app_path('Modules/Reports/ReportsModule.php');
    File::put($module, "<?php\n\n// sentinel-module-file\n");

    $this->artisan('make:saas-module', ['name' => 'Reports'])
        ->expectsOutputToContain('Skipped app/Modules/Reports/ReportsModule.php because it already exists.')
        ->assertSuccessful();

    expect(File::get($module))->toBe("<?php\n\n// sentinel-module-file\n");
});

test('make saas module recreates missing files without overwriting the rest', function () {
    deleteSaasModuleScaffold();

    $this->artisan('make:saas-module', ['name' => 'Reports'])->assertSuccessful();

    $page = resource_path('js/pages/reports/index.tsx');
    $controller = app_path('Http/Controllers/Reports/ReportsController.php');
    $originalController = File::get($controller);

    File::delete($page);

    $this->artisan('make:saas-module', ['name' => 'Reports'])
        ->expectsOutputToContain('Created resources/js/pages/reports/index.tsx.')
        ->assertSuccessful();

    expect(File::exists($page))->toBeTrue()
        ->and(File::get($controller))->toBe($originalController);
});

test('make saas module rejects an invalid name', function () {
    $this->artisan('make:saas-module', ['name' => '123'])
        ->assertFailed();

    expect(File::exists(app_path('Modules/Reports/ReportsModule.php')))->toBeFalse();
});
