<?php

namespace App\Http\Controllers\Support;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Support\StoreSupportRequestRequest;
use App\Mail\MailDelivery;
use App\Mail\SupportRequestMail;
use App\Models\SupportRequest;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SupportRequestController extends Controller
{
    /**
     * Display support requests for the current team.
     */
    public function index(Request $request, Team $current_team): Response
    {
        Gate::authorize('viewAny', [SupportRequest::class, $current_team]);

        $requests = $current_team->supportRequests()
            ->with('user:id,name,email')
            ->latest()
            ->get()
            ->map(fn (SupportRequest $supportRequest) => [
                'id' => $supportRequest->id,
                'subject' => $supportRequest->subject,
                'message' => $supportRequest->message,
                'author' => $supportRequest->user->name,
                'createdAt' => $supportRequest->created_at?->toIso8601String(),
            ]);

        return Inertia::render('support/index', [
            'requests' => $requests,
        ]);
    }

    /**
     * Store a support request for the current team.
     */
    public function store(StoreSupportRequestRequest $request, Team $current_team, AuditLogger $auditLogger, MailDelivery $mailDelivery): RedirectResponse
    {
        Gate::authorize('create', [SupportRequest::class, $current_team]);

        $supportRequest = $current_team->supportRequests()->create([
            'user_id' => $request->user()->id,
            'subject' => $request->validated('subject'),
            'message' => $request->validated('message'),
        ]);

        $auditLogger->record($request->user(), $current_team, 'support.requested', $supportRequest);

        $supportAddress = config('product.support.address');

        if (is_string($supportAddress) && $supportAddress !== '') {
            $mailDelivery->send(
                $supportAddress,
                new SupportRequestMail($supportRequest, $current_team, $request->user()),
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Support request sent.')]);

        return to_route('support.index', $current_team);
    }
}
