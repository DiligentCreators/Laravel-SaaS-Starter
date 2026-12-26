<?php

namespace App\Http\Controllers\Platform;

use App\Enums\EmailLogStatus;
use App\Enums\MailDriver;
use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmailLogController extends Controller
{
    /**
     * Display outgoing email logs.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewCentral', EmailLog::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::enum(EmailLogStatus::class)],
            'mailer' => ['nullable', 'string', Rule::in([
                ...array_column(MailDriver::cases(), 'value'),
                'array',
                'smtp',
            ])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $logs = EmailLog::query()
            ->central()
            ->select([
                'id',
                'mailer',
                'status',
                'from_address',
                'to',
                'subject',
                'created_at',
                'sent_at',
            ])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['mailer'] ?? null, fn ($query, string $mailer) => $query->where('mailer', $mailer))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('subject', 'like', '%'.$search.'%')
                        ->orWhere('from_address', 'like', '%'.$search.'%')
                        ->orWhere('to', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (EmailLog $log) => [
                'id' => $log->id,
                'mailer' => $log->mailer,
                'status' => $log->status->value,
                'statusLabel' => $log->status->label(),
                'fromAddress' => $log->from_address,
                'to' => collect($log->to)->pluck('address')->implode(', '),
                'subject' => $log->subject,
                'createdAt' => $log->created_at?->toIso8601String(),
                'sentAt' => ($log->sent_at ?? $log->created_at)?->toIso8601String(),
            ]);

        return Inertia::render('platform/email-logs/index', [
            'logs' => $logs,
            'filters' => [
                'status' => $filters['status'] ?? '',
                'mailer' => $filters['mailer'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'statuses' => collect(EmailLogStatus::cases())->map(fn (EmailLogStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'mailers' => collect(MailDriver::cases())->map(fn (MailDriver $driver) => [
                'value' => $driver->value,
                'label' => $driver->label(),
            ])->values(),
        ]);
    }

    /**
     * Display a single outgoing email log.
     */
    public function show(int $emailLog): Response
    {
        $log = EmailLog::query()
            ->central()
            ->findOrFail($emailLog);

        Gate::authorize('view', [$log]);

        return Inertia::render('platform/email-logs/show', [
            'log' => [
                'id' => $log->id,
                'mailer' => $log->mailer,
                'status' => $log->status->value,
                'statusLabel' => $log->status->label(),
                'fromAddress' => $log->from_address,
                'fromName' => $log->from_name,
                'to' => $log->to,
                'cc' => $log->cc ?? [],
                'bcc' => $log->bcc ?? [],
                'replyTo' => $log->reply_to ?? [],
                'subject' => $log->subject,
                'htmlBody' => $log->html_body,
                'textBody' => $log->text_body,
                'messageId' => $log->message_id,
                'error' => $log->error,
                'createdAt' => $log->created_at?->toIso8601String(),
                'sentAt' => $log->sent_at?->toIso8601String(),
                'failedAt' => $log->failed_at?->toIso8601String(),
            ],
        ]);
    }
}
