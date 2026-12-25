<?php

use App\Theme\ColorParser;
use App\Theme\Contrast;

test('foreground contrast prefers the higher of near white and near black', function () {
    $contrast = app(Contrast::class);

    $onIndigo = $contrast->foregroundFor('#4f46e5');
    $onAmber = $contrast->foregroundFor('#fde68a');

    expect($onIndigo['color'])->toBe('#ffffff')
        ->and($onIndigo['passes'])->toBeTrue()
        ->and($onIndigo['ratio'])->toBeGreaterThanOrEqual(4.5)
        ->and($onAmber['color'])->toBe('#18181b')
        ->and($onAmber['passes'])->toBeTrue();
});

test('strict hex and oklch colors normalize and invalid values are rejected', function () {
    $parser = app(ColorParser::class);

    expect($parser->normalize('#4F4'))->toBe('#44ff44')
        ->and($parser->normalize('#4F46E5'))->toBe('#4f46e5')
        ->and($parser->normalize('oklch(0.55 0.2 270)'))->toStartWith('#')
        ->and($parser->normalize('#4F46E5; } body { background: red'))->toBeNull()
        ->and($parser->normalize('red'))->toBeNull()
        ->and($parser->normalize('oklch(0.5 0.1 180); }'))->toBeNull();
});
