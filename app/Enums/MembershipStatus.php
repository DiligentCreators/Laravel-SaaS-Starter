<?php

namespace App\Enums;

enum MembershipStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';

    /**
     * Get the display label for the status.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Determine whether the membership may use tenant routes.
     */
    public function allowsAccess(): bool
    {
        return $this === self::Active;
    }
}
