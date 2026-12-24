<?php

use App\WebPush\VapidKeyGenerator;
use Tests\TestCase;

uses(TestCase::class);

test('generated vapid keys decode to a p-256 public point and private scalar', function () {
    $keys = app(VapidKeyGenerator::class)->generate();

    $publicKey = base64_decode(strtr($keys['publicKey'], '-_', '+/'), true);
    $privateKey = base64_decode(strtr($keys['privateKey'], '-_', '+/'), true);

    expect($publicKey)->toBeString()
        ->and(strlen($publicKey))->toBe(65)
        ->and($publicKey[0])->toBe("\x04")
        ->and($privateKey)->toBeString()
        ->and(strlen($privateKey))->toBe(32);
});
