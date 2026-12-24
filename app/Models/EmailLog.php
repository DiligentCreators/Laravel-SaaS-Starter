<?php

namespace App\Models;

use App\Enums\EmailLogOrigin;
use App\Enums\EmailLogStatus;
use Database\Factories\EmailLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $team_id
 * @property EmailLogOrigin $origin
 * @property string $mailer
 * @property EmailLogStatus $status
 * @property string|null $from_address
 * @property string|null $from_name
 * @property list<array{address: string, name: string|null}> $to
 * @property list<array{address: string, name: string|null}>|null $cc
 * @property list<array{address: string, name: string|null}>|null $bcc
 * @property list<array{address: string, name: string|null}>|null $reply_to
 * @property string|null $subject
 * @property string|null $html_body
 * @property string|null $text_body
 * @property string|null $message_id
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon|null $failed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team|null $team
 */
#[Fillable([
    'team_id',
    'origin',
    'mailer',
    'status',
    'from_address',
    'from_name',
    'to',
    'cc',
    'bcc',
    'reply_to',
    'subject',
    'html_body',
    'text_body',
    'message_id',
    'error',
    'sent_at',
    'failed_at',
])]
class EmailLog extends Model
{
    /** @use HasFactory<EmailLogFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => EmailLogOrigin::class,
            'status' => EmailLogStatus::class,
            'to' => 'array',
            'cc' => 'array',
            'bcc' => 'array',
            'reply_to' => 'array',
            'html_body' => 'encrypted',
            'text_body' => 'encrypted',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /**
     * Get the tenant that owns this log, if any.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Limit the query to Central mail.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function central(Builder $query): void
    {
        $query->where('origin', EmailLogOrigin::Central)
            ->whereNull('team_id');
    }

    /**
     * Limit the query to one tenant's mail.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forTenant(Builder $query, Team $team): void
    {
        $query->where('origin', EmailLogOrigin::Tenant)
            ->where('team_id', $team->id);
    }
}
