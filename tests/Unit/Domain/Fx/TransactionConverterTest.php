<?php

use App\Domain\Fx\FxQuote;
use App\Domain\Fx\TransactionConverter;
use App\Domain\Money\Amount;
use Carbon\CarbonImmutable;

/** Received amount of a transfer between currencies (M2/4 decision): through RON, HALF_UP once. */
function quote(string $currency, ?string $rate): FxQuote
{
    $day = CarbonImmutable::parse('2027-01-06');

    return match (true) {
        $currency === 'RON' => FxQuote::base($day),
        $rate === null => FxQuote::pending($currency, null, null),
        default => FxQuote::bnr($currency, $rate, $day, false),
    };
}

it('converts lei to a foreign currency (mockup T4: 500,00 lei → 100,50 € at 4,9750)', function () {
    $received = TransactionConverter::counterAmount(Amount::ofMinor(50000, 'RON'), quote('RON', null), quote('EUR', '4.97500000'));

    expect($received?->minor())->toBe(10050)->and($received?->currency())->toBe('EUR');
});

it('converts a foreign currency to lei', function () {
    $received = TransactionConverter::counterAmount(Amount::ofMinor(4999, 'EUR'), quote('EUR', '4.97500000'), quote('RON', null));

    expect($received?->minor())->toBe(24870)->and($received?->currency())->toBe('RON');
});

it('converts between two foreign currencies through RON, rounding once', function () {
    // 100,00 € × 4,9780 / 4,3651 = 114,0409… $
    $received = TransactionConverter::counterAmount(Amount::ofMinor(10000, 'EUR'), quote('EUR', '4.97800000'), quote('USD', '4.36510000'));

    expect($received?->minor())->toBe(11404)->and($received?->currency())->toBe('USD');
});

it('rounds half up', function () {
    // 1,00 RON / 0,08 = 12,50 units exactly; 0,01 RON / 0,08 = 0,125 → 0,13.
    expect(TransactionConverter::counterAmount(Amount::ofMinor(1, 'RON'), quote('RON', null), quote('USD', '0.08'))?->minor())->toBe(13);
});

it('keeps the amount for the same currency', function () {
    $received = TransactionConverter::counterAmount(Amount::ofMinor(50000, 'RON'), quote('RON', null), quote('RON', null));

    expect($received?->minor())->toBe(50000);
});

it('has no received amount without a rate', function () {
    expect(TransactionConverter::counterAmount(Amount::ofMinor(50000, 'RON'), quote('RON', null), quote('EUR', null)))->toBeNull();
});
