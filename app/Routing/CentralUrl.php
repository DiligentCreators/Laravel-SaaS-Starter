<?php

namespace App\Routing;

class CentralUrl
{
    public function __construct(private CentralPrefix $prefix) {}

    /**
     * Get the current Central base path, including the leading slash.
     */
    public function path(): string
    {
        return '/'.$this->prefix->current();
    }

    /**
     * Get the absolute Central base URL.
     */
    public function to(string $path = ''): string
    {
        $suffix = trim($path, '/');

        return url($this->path().($suffix === '' ? '' : '/'.$suffix));
    }

    /**
     * Get the named Central overview URL.
     */
    public function overview(): string
    {
        return route('platform.overview');
    }
}
