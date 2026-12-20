<?php

namespace App\Tenancy;

use App\Models\Team;
use Illuminate\Support\Facades\Context;

class TenantContext
{
    private ?Team $tenant = null;

    private bool $isolationRequired = false;

    private int $bypassDepth = 0;

    /**
     * @var list<array{tenant: Team|null, isolationRequired: bool, bypassDepth: int}>
     */
    private array $stack = [];

    /**
     * Bind the current tenant and publish its identifier to the request context.
     */
    public function set(Team $tenant): void
    {
        $this->tenant = $tenant;
        $this->isolationRequired = true;

        Context::add('tenant_id', $tenant->id);
    }

    /**
     * Require tenant isolation even when no tenant has been resolved.
     */
    public function requireIsolation(): void
    {
        $this->isolationRequired = true;
    }

    /**
     * Clear tenant state for the current lifecycle.
     */
    public function clear(): void
    {
        $this->tenant = null;
        $this->isolationRequired = false;
        $this->bypassDepth = 0;

        Context::forget('tenant_id');
    }

    public function tenant(): ?Team
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function isolationRequired(): bool
    {
        return $this->isolationRequired;
    }

    public function isBypassed(): bool
    {
        return $this->bypassDepth > 0;
    }

    /**
     * Run a callback without the tenant scope.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function bypass(callable $callback): mixed
    {
        $this->bypassDepth++;

        try {
            return $callback();
        } finally {
            $this->bypassDepth--;
        }
    }

    /**
     * Remember the current tenant state before a nested lifecycle, such as a queued job.
     */
    public function push(): void
    {
        $this->stack[] = [
            'tenant' => $this->tenant,
            'isolationRequired' => $this->isolationRequired,
            'bypassDepth' => $this->bypassDepth,
        ];
    }

    /**
     * Restore the tenant state saved by {@see push()}.
     */
    public function pop(): void
    {
        $previous = array_pop($this->stack);

        if ($previous === null) {
            $this->clear();

            return;
        }

        $this->tenant = $previous['tenant'];
        $this->isolationRequired = $previous['isolationRequired'];
        $this->bypassDepth = $previous['bypassDepth'];

        if ($this->tenant !== null) {
            Context::add('tenant_id', $this->tenant->id);
        } else {
            Context::forget('tenant_id');
        }
    }
}
