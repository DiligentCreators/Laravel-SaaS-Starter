<?php

namespace App\Modules\Branches;

use App\Modules\Module;

class BranchesModule extends Module
{
    public function key(): string
    {
        return 'branches';
    }

    public function name(): string
    {
        return 'Branches';
    }

    public function description(): string
    {
        return 'Organize the workspace into branches and members.';
    }

    public function category(): string
    {
        return 'foundation';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        return [
            $this->permission('branches.view', 'View branches', 'branches', 'Branches', 'view'),
            $this->permission('branches.create', 'Create branches', 'branches', 'Branches', 'create'),
            $this->permission('branches.edit', 'Edit branches', 'branches', 'Branches', 'edit'),
            $this->permission('branches.delete', 'Delete branches', 'branches', 'Branches', 'delete'),
            $this->permission('branches.assign', 'Assign branch members', 'branches', 'Branches', 'custom'),
        ];
    }
}
