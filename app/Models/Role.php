<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property int|null $team_id
 * @property string $name
 * @property string $guard_name
 * @property string|null $description
 * @property bool $is_protected
 */
#[Fillable(['name', 'guard_name', 'team_id', 'description', 'is_protected'])]
class Role extends SpatieRole
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_protected' => 'boolean',
        ];
    }

    /**
     * Determine whether this role is a protected system role.
     */
    public function isProtected(): bool
    {
        return $this->is_protected || in_array($this->name, ['Owner', 'Admin', 'Member'], true);
    }

    /**
     * Determine whether this is the protected Owner role.
     */
    public function isOwner(): bool
    {
        return $this->name === 'Owner';
    }
}
