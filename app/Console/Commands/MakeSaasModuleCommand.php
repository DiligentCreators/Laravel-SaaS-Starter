<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Signature('make:saas-module {name : The module class name, for example Reports}')]
#[Description('Scaffold a SaaS module class, routes, controller, migration, page, and test')]
class MakeSaasModuleCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = Str::studly((string) $this->argument('name'));

        if ($name === '' || ! preg_match('/^[A-Z][A-Za-z0-9]+$/', $name)) {
            $this->error('Use a StudlyCase module name that starts with a letter.');

            return self::FAILURE;
        }

        $key = Str::kebab($name);
        $replacements = [
            'name' => $name,
            'class' => $name.'Module',
            'controller' => $name.'Controller',
            'key' => $key,
            'label' => Str::headline($name),
            'table' => Str::snake(Str::pluralStudly($name)),
        ];

        $created = 0;

        foreach ($this->targets($name, $key, $replacements['table']) as $target) {
            $created += $this->writeUnlessExists(
                $target['path'],
                $this->render($target['stub'], $replacements),
            ) ? 1 : 0;
        }

        if ($created === 0) {
            $this->warn('No new files were created. Existing files were left unchanged.');
        }

        $this->line('Register '.$name.'Module in App\\Modules\\ModuleRegistry::builtIn().');
        $this->line('Add a matching '.$key.' key to config/product.php and resources/js/types/product.ts.');
        $this->line('Tenant routes in routes/modules/'.$key.'.php are loaded from routes/tenant.php.');
        $this->line('Protect routes with middleware module:'.$key.'.');
        $this->line('Add a BelongsToTenant model, factory, navigation entry, and isolation tests. See docs/module-blueprint.md.');

        return self::SUCCESS;
    }

    /**
     * Scaffold destinations for the module.
     *
     * @return list<array{path: string, stub: string}>
     */
    private function targets(string $name, string $key, string $table): array
    {
        return [
            [
                'path' => app_path('Modules/'.$name.'/'.$name.'Module.php'),
                'stub' => 'module.stub',
            ],
            [
                'path' => base_path('routes/modules/'.$key.'.php'),
                'stub' => 'routes.stub',
            ],
            [
                'path' => app_path('Http/Controllers/'.$name.'/'.$name.'Controller.php'),
                'stub' => 'controller.stub',
            ],
            [
                'path' => $this->migrationPath($table),
                'stub' => 'migration.stub',
            ],
            [
                'path' => resource_path('js/pages/'.$key.'/index.tsx'),
                'stub' => 'page.stub',
            ],
            [
                'path' => base_path('tests/Feature/'.$name.'/'.$name.'ModuleTest.php'),
                'stub' => 'test.stub',
            ],
        ];
    }

    /**
     * Reuse an existing create-table migration or allocate a new timestamped path.
     */
    private function migrationPath(string $table): string
    {
        $existing = File::glob(database_path('migrations/*_create_'.$table.'_table.php')) ?: [];

        if ($existing !== []) {
            return $existing[0];
        }

        return database_path('migrations/'.date('Y_m_d_His').'_create_'.$table.'_table.php');
    }

    /**
     * Write a rendered stub unless the destination already exists.
     */
    private function writeUnlessExists(string $path, string $contents): bool
    {
        if (File::exists($path)) {
            $this->warn('Skipped '.$this->relativePath($path).' because it already exists.');

            return false;
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);
        $this->info('Created '.$this->relativePath($path).'.');

        return true;
    }

    /**
     * Render a module stub.
     *
     * @param  array<string, string>  $replacements
     */
    private function render(string $stub, array $replacements): string
    {
        $contents = File::get(base_path('stubs/saas-module/'.$stub));

        foreach ($replacements as $key => $value) {
            $contents = str_replace('{{ '.$key.' }}', $value, $contents);
        }

        return $contents;
    }

    /**
     * Present a project-relative path in command output.
     */
    private function relativePath(string $path): string
    {
        return str_replace('\\', '/', Str::after($path, base_path().DIRECTORY_SEPARATOR));
    }
}
