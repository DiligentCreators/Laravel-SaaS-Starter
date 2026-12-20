<?php

use App\Sms\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

test('the log sms driver writes the message without sending it externally', function () {
    Log::spy();

    app(SmsSender::class)->send('+15555550100', 'Your verification code is 123456');

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(function (string $message, array $context): bool {
            return $message === 'SMS message queued for the log driver.'
                && $context['to'] === '+15555550100'
                && $context['message'] === 'Your verification code is 123456';
        });
});
