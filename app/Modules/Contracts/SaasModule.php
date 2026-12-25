<?php

namespace App\Modules\Contracts;

use App\Permissions\PermissionDefinition;

interface SaasModule
{
    /**
     * Get the stable module key used by config, middleware, and overrides.
     */
    public function key(): string;

    /**
     * Get the display name shown in Central module screens.
     */
    public function name(): string;

    /**
     * Get the short description shown in Central module screens.
     */
    public function description(): string;

    /**
     * Get the module category used for grouping.
     */
    public function category(): string;

    /**
     * Determine whether the module is enabled before product settings override it.
     */
    public function enabledByDefault(): bool;

    /**
     * Determine whether Central cannot turn this module off.
     */
    public function locked(): bool;

    /**
     * Permission definitions this module contributes to the workspace matrix.
     *
     * @return list<PermissionDefinition>
     */
    public function permissions(): array;
}
