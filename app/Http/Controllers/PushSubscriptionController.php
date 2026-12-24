<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeletePushSubscriptionRequest;
use App\Http\Requests\StorePushSubscriptionRequest;
use Illuminate\Http\RedirectResponse;

class PushSubscriptionController extends Controller
{
    /**
     * Store or update the authenticated user's push subscription.
     */
    public function store(StorePushSubscriptionRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $user->updatePushSubscription(
            $request->validated('endpoint'),
            $request->validated('keys.p256dh'),
            $request->validated('keys.auth'),
            $request->validated('contentEncoding') ?? 'aes128gcm',
        );

        return back();
    }

    /**
     * Delete the authenticated user's push subscription.
     */
    public function destroy(DeletePushSubscriptionRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $user->deletePushSubscription($request->validated('endpoint'));

        return back();
    }
}
