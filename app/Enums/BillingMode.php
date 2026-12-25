<?php

namespace App\Enums;

enum BillingMode: string
{
    case PerWorkspace = 'per_workspace';
    case PerModule = 'per_module';
    case Hybrid = 'hybrid';

    /**
     * Get the display label for the billing mode.
     */
    public function label(): string
    {
        return match ($this) {
            self::PerWorkspace => 'Per workspace',
            self::PerModule => 'Per module',
            self::Hybrid => 'Hybrid',
        };
    }

    /**
     * Determine whether invoices include a workspace base line.
     */
    public function chargesWorkspace(): bool
    {
        return $this === self::PerWorkspace || $this === self::Hybrid;
    }

    /**
     * Determine whether invoices include enabled module lines.
     */
    public function chargesModules(): bool
    {
        return $this === self::PerModule || $this === self::Hybrid;
    }
}
