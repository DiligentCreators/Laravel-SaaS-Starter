<?php

namespace App\Models;

use App\Settings\RuntimeSettingsCache;
use Database\Factories\WebPushSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property bool $enabled
 * @property string|null $vapid_public_key
 * @property string|null $vapid_private_key
 * @property string|null $vapid_subject
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'enabled',
    'vapid_public_key',
    'vapid_private_key',
    'vapid_subject',
])]
#[Hidden(['vapid_private_key'])]
class WebPushSetting extends Model
{
    /** @use HasFactory<WebPushSettingFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'enabled' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'vapid_private_key' => 'encrypted',
        ];
    }

    /**
     * Invalidate cached Web Push settings after writes.
     */
    protected static function booted(): void
    {
        static::saved(function (): void {
            app(RuntimeSettingsCache::class)->forget(RuntimeSettingsCache::WEB_PUSH);
        });

        static::deleted(function (): void {
            app(RuntimeSettingsCache::class)->forget(RuntimeSettingsCache::WEB_PUSH);
        });
    }
}
