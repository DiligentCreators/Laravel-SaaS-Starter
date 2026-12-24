<?php

namespace App\Settings;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class RuntimeSettingsCache
{
    public const MAIL = 'settings.mail';

    public const PRODUCT = 'settings.product';

    public const WEB_PUSH = 'settings.web_push';

    /**
     * Remember a settings payload after the table is ready.
     *
     * Missing tables are not cached, so the first migrate can still boot.
     * Cache attribute arrays rather than Eloquent models so database and file
     * stores can serialize the payload safely.
     *
     * @param  callable(): (array<string, mixed>|null)  $loader
     * @return array<string, mixed>|null
     */
    public function remember(string $key, string $table, callable $loader): ?array
    {
        $cached = Cache::get($key);

        if (is_array($cached) && array_key_exists('value', $cached)) {
            $value = $cached['value'];

            return is_array($value) ? $value : null;
        }

        try {
            $tableReady = Schema::hasTable($table);
        } catch (Throwable) {
            $value = $loader();

            return is_array($value) ? $value : null;
        }

        if (! $tableReady) {
            $value = $loader();

            return is_array($value) ? $value : null;
        }

        $value = $loader();
        $payload = is_array($value) ? $value : null;

        Cache::forever($key, ['value' => $payload]);

        return $payload;
    }

    /**
     * Drop a cached settings payload.
     */
    public function forget(string $key): void
    {
        Cache::forget($key);
    }
}
