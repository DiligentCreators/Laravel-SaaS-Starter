<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Enums\MailDriver;
use Database\Factories\TeamMailSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $team_id
 * @property bool $use_platform_default
 * @property MailDriver|null $mailer
 * @property string|null $from_address
 * @property string|null $from_name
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
    'team_id',
    'use_platform_default',
    'mailer',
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
class TeamMailSetting extends Model
{
    /** @use HasFactory<TeamMailSettingFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'use_platform_default' => true,
    ];

    /**
     * Get the workspace that owns these mail settings.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'use_platform_default' => 'boolean',
            'mailer' => MailDriver::class,
            'smtp_port' => 'integer',
            'smtp_password' => 'encrypted',
            'postmark_token' => 'encrypted',
            'mailgun_secret' => 'encrypted',
            'ses_key' => 'encrypted',
            'ses_secret' => 'encrypted',
        ];
    }

    /**
     * Determine whether this workspace should send through its own provider.
     */
    public function usesCustomProvider(): bool
    {
        return ! $this->use_platform_default && $this->mailer instanceof MailDriver;
    }
}
