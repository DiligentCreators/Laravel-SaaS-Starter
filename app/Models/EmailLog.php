<?php

namespace App\Models;

use App\Enums\EmailLogStatus;
use Database\Factories\EmailLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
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
 */
#[Fillable([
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
}
