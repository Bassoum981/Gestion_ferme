<?php

use App\Support\Quantity;

test('conversion texte ↔ millièmes, virgule ou point', function () {
    expect(Quantity::toMilli('12,5'))->toBe(12500)
        ->and(Quantity::toMilli('12.125'))->toBe(12125)
        ->and(Quantity::toMilli(3))->toBe(3000)
        ->and(Quantity::toMilli('-0,5'))->toBe(-500)
        ->and(Quantity::toDecimal(12500))->toBe('12.500')
        ->and(Quantity::toDecimal(-500))->toBe('-0.500')
        ->and(Quantity::format(12500))->toBe('12,5')
        ->and(Quantity::format(1250000))->toBe('1 250')
        ->and(Quantity::format(125))->toBe('0,125');
});

test('quantité invalide ou plus de trois décimales refusée', function (string $value) {
    expect(fn () => Quantity::toMilli($value))->toThrow(InvalidArgumentException::class);
})->with(['abc', '1,2345', '', '1e3']);
