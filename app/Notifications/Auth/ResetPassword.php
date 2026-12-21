<?php

namespace App\Notifications\Auth;

use App\Notifications\Concerns\RespectsMailDelivery;
use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class ResetPassword extends BaseResetPassword implements ShouldQueue
{
    use Queueable;
    use RespectsMailDelivery;

    /**
     * Password reset mail stays on the request until platform settings queue it.
     */
    protected function queuesMailByDefault(): bool
    {
        return false;
    }
}
