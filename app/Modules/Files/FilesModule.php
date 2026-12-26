<?php

namespace App\Modules\Files;

use App\Modules\Module;

class FilesModule extends Module
{
    public function key(): string
    {
        return 'files';
    }

    public function name(): string
    {
        return 'Files';
    }

    public function description(): string
    {
        return 'Store and share private workspace files.';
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
            $this->permission('files.view', 'View files', 'files', 'Files', 'view'),
            $this->permission('files.create', 'Upload files', 'files', 'Files', 'create'),
            $this->permission('files.delete', 'Delete files', 'files', 'Files', 'delete'),
        ];
    }
}
