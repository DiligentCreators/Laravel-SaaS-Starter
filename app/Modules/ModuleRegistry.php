<?php

namespace App\Modules;

use App\Modules\Api\ApiModule;
use App\Modules\Audit\AuditModule;
use App\Modules\Billing\BillingModule;
use App\Modules\Branches\BranchesModule;
use App\Modules\Contracts\SaasModule;
use App\Modules\Domains\DomainsModule;
use App\Modules\Files\FilesModule;
use App\Modules\Notifications\NotificationsModule;
use App\Modules\Platform\PlatformModule;
use App\Modules\Realtime\RealtimeModule;
use App\Modules\Sms\SmsModule;
use App\Modules\Socialite\SocialiteModule;
use App\Modules\Support\SupportModule;
use InvalidArgumentException;

class ModuleRegistry
{
    /**
     * @var array<string, SaasModule>|null
     */
    private ?array $modules = null;

    /**
     * Get every registered module keyed by module key.
     *
     * @return array<string, SaasModule>
     */
    public function all(): array
    {
        return $this->modules ??= $this->discover();
    }

    /**
     * Get the registered module keys.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->all());
    }

    /**
     * Determine whether the module key is registered.
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    /**
     * Get a registered module or fail closed for unknown keys.
     */
    public function get(string $key): ?SaasModule
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Register an additional module class. Used by tests and product bootstraps.
     *
     * @param  class-string<SaasModule>  $module
     */
    public function register(string $module): void
    {
        $instance = app($module);

        if (! $instance instanceof SaasModule) {
            throw new InvalidArgumentException('Registered modules must implement SaasModule.');
        }

        $modules = $this->all();
        $modules[$instance->key()] = $instance;
        $this->modules = $modules;
    }

    /**
     * Build the built-in module list.
     *
     * @return array<string, SaasModule>
     */
    private function discover(): array
    {
        $modules = [];

        foreach ($this->builtIn() as $class) {
            $module = app($class);
            $modules[$module->key()] = $module;
        }

        return $modules;
    }

    /**
     * Built-in module classes shipped with the foundation.
     *
     * @return list<class-string<SaasModule>>
     */
    public function builtIn(): array
    {
        return [
            BillingModule::class,
            BranchesModule::class,
            FilesModule::class,
            NotificationsModule::class,
            AuditModule::class,
            ApiModule::class,
            PlatformModule::class,
            DomainsModule::class,
            SocialiteModule::class,
            SmsModule::class,
            SupportModule::class,
            RealtimeModule::class,
        ];
    }
}
