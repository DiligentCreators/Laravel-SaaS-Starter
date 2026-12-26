<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use Database\Factories\WorkspaceWebhookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $team_id
 * @property string $url
 * @property string|null $description
 * @property list<string> $events
 * @property string $signing_secret
 * @property string $secret_last_four
 * @property bool $is_active
 * @property string|null $last_delivery_status
 * @property int|null $last_delivery_code
 * @property Carbon|null $last_delivery_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'team_id',
    'url',
    'description',
    'events',
    'signing_secret',
    'secret_last_four',
    'is_active',
    'last_delivery_status',
    'last_delivery_code',
    'last_delivery_at',
])]
#[Hidden(['signing_secret'])]
class WorkspaceWebhook extends Model
{
    /** @use HasFactory<WorkspaceWebhookFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the workspace that owns this endpoint.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get recent deliveries for this endpoint.
     *
     * @return HasMany<WorkspaceWebhookDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WorkspaceWebhookDelivery::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'events' => 'array',
            'signing_secret' => 'encrypted',
            'is_active' => 'boolean',
            'last_delivery_code' => 'integer',
            'last_delivery_at' => 'datetime',
        ];
    }

    /**
     * Generate a new signing secret and remember its last four characters.
     */
    public function rotateSecret(): string
    {
        $secret = 'whsec_'.Str::lower(Str::random(40));

        $this->forceFill([
            'signing_secret' => $secret,
            'secret_last_four' => substr($secret, -4),
        ])->save();

        return $secret;
    }
}
