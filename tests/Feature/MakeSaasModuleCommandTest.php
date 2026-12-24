<?php

use Illuminate\Support\Facades\File;

test('make saas module creates a starter module class', function () {
    $path = app_path('Modules/Reports/ReportsModule.php');

    if (File::exists($path)) {
        File::delete($path);
    }

    $this->artisan('make:saas-module', ['name' => 'Reports'])
        ->expectsOutputToContain('ReportsModule created.')
        ->assertSuccessful();

    expect(File::exists($path))->toBeTrue()
        ->and(File::get($path))->toContain('class ReportsModule extends Module')
        ->and(File::get($path))->toContain("return 'reports';");

    File::delete($path);
    File::deleteDirectory(app_path('Modules/Reports'));
});

test('make saas module rejects an invalid name', function () {
    $this->artisan('make:saas-module', ['name' => '123'])
        ->assertFailed();
});
