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
        return 'Private tenant file storage.';
    }

    public function category(): string
    {
        return 'foundation';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }
}
