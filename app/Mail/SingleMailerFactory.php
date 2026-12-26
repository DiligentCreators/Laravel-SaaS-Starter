<?php

namespace App\Mail;

use Illuminate\Contracts\Mail\Factory;
use Illuminate\Contracts\Mail\Mailer;

class SingleMailerFactory implements Factory
{
    public function __construct(private Mailer $mailer) {}

    /**
     * Always return the isolated mailer for this send.
     *
     * @param  \UnitEnum|string|null  $name
     */
    public function mailer($name = null): Mailer
    {
        return $this->mailer;
    }
}
