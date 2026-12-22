<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Mail settings test',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $application = e((string) config('app.name'));

        return new Content(
            htmlString: '<p>This test email confirms that '.$application.' can send mail with the current platform settings.</p>',
        );
    }
}
