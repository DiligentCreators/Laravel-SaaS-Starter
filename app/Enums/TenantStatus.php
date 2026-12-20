<?php

namespace App\Enums;

enum TenantStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Deactivated = 'deactivated';
    case Archived = 'archived';

    /**
     * Get the display label for the status.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Determine whether tenant application routes may be used.
     */
    public function allowsTenantAccess(): bool
    {
        return $this === self::Active;
    }

    /**
     * Determine whether this status may change to the given status.
     */
    public function canTransitionTo(self $status): bool
    {
        if ($this === $status) {
            return true;
        }

        return match ($this) {
            self::Active => in_array($status, [self::Suspended, self::Deactivated], true),
            self::Suspended => in_array($status, [self::Active, self::Deactivated], true),
            self::Deactivated => in_array($status, [self::Active, self::Archived], true),
            self::Archived => false,
        };
    }
}
