<?php

declare(strict_types=1);

use App\Support\Money;

it('adds decimal amounts without floating point drift', function () {
    expect(Money::add('0.1', '0.2'))->toBe('0.30')
        ->and(Money::add('1234.56', '0.44'))->toBe('1235.00');
});

it('subtracts amounts at cent precision', function () {
    expect(Money::sub('100.00', '0.05'))->toBe('99.95')
        ->and(Money::sub('10.00', '10.00'))->toBe('0.00');
});

it('multiplies amounts at cent precision', function () {
    expect(Money::mul('1234.56', '3'))->toBe('3703.68');
});

it('splits an amount across a nisbah ratio', function () {
    expect(Money::div('100.00', '3'))->toBe('33.33')
        ->and(Money::div('200.00', '3'))->toBe('66.67')
        ->and(Money::div('100.00', '2'))->toBe('50.00');
});

it('rounds half up away from zero', function () {
    expect(Money::add('0.001', '0.004'))->toBe('0.01')
        ->and(Money::add('0.001', '0.003'))->toBe('0.00')
        ->and(Money::sub('0', '0.005'))->toBe('-0.01')
        ->and(Money::sub('0', '0.004'))->toBe('0.00');
});

it('honours an explicit target scale', function () {
    expect(Money::add('1.005', '0', 3))->toBe('1.005')
        ->and(Money::add('1.0055', '0', 3))->toBe('1.006');
});

it('compares amounts', function () {
    expect(Money::cmp('100.00', '100.00'))->toBe(0)
        ->and(Money::cmp('100.00', '100.01'))->toBe(-1)
        ->and(Money::cmp('100.01', '100.00'))->toBe(1);
});

it('rejects division by zero', function () {
    Money::div('100.00', '0');
})->throws(InvalidArgumentException::class);

it('rejects input that is not a plain decimal', function () {
    Money::add('1,50', '1.00');
})->throws(InvalidArgumentException::class);
