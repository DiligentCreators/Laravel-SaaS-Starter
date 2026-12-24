<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('make:saas-module {name : The module class name, for example Reports}')]
#[Description('Create a starter SaaS module class')]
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
        $class = $name.'Module';
        $directory = app_path('Modules/'.$name);
        $path = $directory.'/'.$class.'.php';

        if (file_exists($path)) {
            $this->error($class.' already exists.');

            return self::FAILURE;
        }

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error('The module directory could not be created.');

            return self::FAILURE;
        }

        file_put_contents($path, $this->stub($name, $class, $key));

        $this->info($class.' created.');
        $this->line('Register it in App\\Modules\\ModuleRegistry::builtIn().');
        $this->line('Add a matching key to config/product.php modules and the product settings form.');
        $this->line('Protect routes with middleware module:'.$key.'.');

        return self::SUCCESS;
    }

    /**
     * Build the starter module class.
     */
    private function stub(string $name, string $class, string $key): string
    {
        return <<<PHP
<?php

namespace App\\Modules\\{$name};

use App\\Modules\\Module;

class {$class} extends Module
{
    public function key(): string
    {
        return '{$key}';
    }

    public function name(): string
    {
        return '{$name}';
    }

    public function description(): string
    {
        return 'Describe this module.';
    }

    public function category(): string
    {
        return 'custom';
    }

    public function enabledByDefault(): bool
    {
        return false;
    }
}

PHP;
    }
}
