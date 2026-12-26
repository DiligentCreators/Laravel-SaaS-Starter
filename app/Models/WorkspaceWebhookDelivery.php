<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use Database\Factories\WorkspaceWebhookDeliveryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $team_id
 * @property int $workspace_webhook_id
 * @property string $event
 * @property string $status
 * @property int|null $response_code
 * @property int|null $duration_ms
 * @property string|null $error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'team_id',
    'workspace_webhook_id',
    'event',
    'status',
    'response_code',
    'duration_ms',
    'error',
])]
class WorkspaceWebhookDelivery extends Model
{
    /** @use HasFactory<WorkspaceWebhookDeliveryFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the endpoint that produced this delivery.
     *
     * @return BelongsTo<WorkspaceWebhook, $this>
     */
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(WorkspaceWebhook::class, 'workspace_webhook_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'response_code' => 'integer',
            'duration_ms' => 'integer',
        ];
    }
}
