<?php

namespace App\Notifications\Auth;

use App\Notifications\Concerns\RespectsMailDelivery;
use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class VerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    use Queueable;
    use RespectsMailDelivery;

    /**
     * Verification mail stays on the request until platform settings queue it.
     */
    protected function queuesMailByDefault(): bool
    {
        return false;
    }
}
