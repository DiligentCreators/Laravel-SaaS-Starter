<?php

namespace App\Notifications\Concerns;

use App\Mail\MailDelivery;

trait RespectsMailDelivery
{
    /**
     * Determine the queue connection used for the mail channel.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return [
            'mail' => app(MailDelivery::class)->connectionForMail($this->queuesMailByDefault()),
        ];
    }

    /**
     * Determine whether this notification queues mail when no platform setting exists.
     */
    abstract protected function queuesMailByDefault(): bool;
}
