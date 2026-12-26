<?php

namespace App\Mail;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

class RejectedWorkspaceMailTransport implements TransportInterface
{
    public const NAME = 'workspace-rejected';

    /**
     * Refuse delivery without opening a network connection.
     */
    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        throw new TransportException('The workspace mail provider could not be used.');
    }

    /**
     * Get the transport name used by the mailer.
     */
    public function __toString(): string
    {
        return self::NAME;
    }
}
