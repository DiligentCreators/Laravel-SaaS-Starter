<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreContactRequest;
use App\Mail\ContactMessageMail;
use App\Mail\MailDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ContactController extends Controller
{
    public function __construct(private MailDelivery $mailDelivery) {}

    /**
     * Accept a public contact message.
     */
    public function store(StoreContactRequest $request): RedirectResponse
    {
        $name = $request->validated('name');
        $email = $request->validated('email');
        $subject = $request->validated('subject');
        $message = $request->validated('message');
        $supportAddress = config('product.support.address');

        if (is_string($supportAddress) && $supportAddress !== '') {
            $this->mailDelivery->send(
                $supportAddress,
                new ContactMessageMail($name, $email, $subject, $message),
            );
        } else {
            Log::info('Public contact message received.', [
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $message,
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks. Your message has been received.')]);

        return to_route('contact');
    }
}
