<?php

namespace App\Models;

use App\Enums\MailDelivery;
use App\Enums\MailDriver;
use App\Settings\RuntimeSettingsCache;
use Database\Factories\MailSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property MailDriver $mailer
 * @property MailDelivery $delivery
 * @property string $from_address
 * @property string $from_name
 * @property string|null $smtp_host
 * @property int|null $smtp_port
 * @property string|null $smtp_username
 * @property string|null $smtp_password
 * @property string|null $smtp_scheme
 * @property string|null $postmark_token
 * @property string|null $postmark_message_stream
 * @property string|null $mailgun_domain
 * @property string|null $mailgun_region
 * @property string|null $mailgun_username
 * @property string|null $mailgun_secret
 * @property string|null $ses_key
 * @property string|null $ses_secret
 * @property string|null $ses_region
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'mailer',
    'delivery',
    'from_address',
    'from_name',
    'smtp_host',
    'smtp_port',
    'smtp_username',
    'smtp_password',
    'smtp_scheme',
    'postmark_token',
    'postmark_message_stream',
    'mailgun_domain',
    'mailgun_region',
    'mailgun_username',
    'mailgun_secret',
    'ses_key',
    'ses_secret',
    'ses_region',
])]
#[Hidden(['smtp_password', 'postmark_token', 'mailgun_secret', 'ses_key', 'ses_secret'])]
class MailSetting extends Model
{
    /** @use HasFactory<MailSettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mailer' => MailDriver::class,
            'delivery' => MailDelivery::class,
            'smtp_port' => 'integer',
            'smtp_password' => 'encrypted',
            'postmark_token' => 'encrypted',
            'mailgun_secret' => 'encrypted',
            'ses_key' => 'encrypted',
            'ses_secret' => 'encrypted',
        ];
    }

    /**
     * Invalidate cached mail settings after writes.
     */
    protected static function booted(): void
    {
        static::saved(function (): void {
            app(RuntimeSettingsCache::class)->forget(RuntimeSettingsCache::MAIL);
        });

        static::deleted(function (): void {
            app(RuntimeSettingsCache::class)->forget(RuntimeSettingsCache::MAIL);
        });
    }
}
