<?php

use App\Domain\Money\Amount;
use App\Domain\Money\AmountOutOfRange;
use App\Domain\Money\MoneyFormatter;
use App\Domain\Money\UnsupportedCurrency;
use Brick\Money\Exception\MoneyMismatchException;

describe('formatting', function () {
    /** Same cases as resources/js/lib/money.test.ts: the API `formatted` equals the frontend output. */
    $cases = json_decode(
        (string) file_get_contents(__DIR__.'/../../../Fixtures/money-format-cases.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    it('formats like Intl ro-RO (narrow symbol)', function (int $minor, string $currency, string $formatted) {
        expect(Amount::ofMinor($minor, $currency)->formatted())->toBe($formatted);
    })->with(array_map(fn (array $c) => [$c['minor'], $c['currency'], $c['formatted']], $cases));

    it('formats RON with "lei" and EUR with "€", separated by a no-break space', function () {
        expect(Amount::ofMinor(123456, 'RON')->formatted())->toBe("1.234,56\u{00A0}lei")
            ->and(Amount::ofMinor(4999, 'EUR')->formatted())->toBe("49,99\u{00A0}€");
    });

    it('groups large amounts and keeps 2 decimals', function () {
        expect(MoneyFormatter::number(1_234_567_890_123_456))->toBe('12.345.678.901.234,56')
            ->and(MoneyFormatter::number(PHP_INT_MAX))->toBe('92.233.720.368.547.758,07')
            ->and(MoneyFormatter::number(1))->toBe('0,01')
            ->and(MoneyFormatter::number(-5))->toBe('-0,05');
    });
});

describe('rounding (HALF_UP)', function () {
    it('converts 49,99 EUR at 4,9750 to 24870 bani (docs/domeniu.md §9)', function () {
        $ron = Amount::ofMinor(4999, 'EUR')->convertedAt('4.9750');

        // 4999 × 4.9750 = 24870.025 → 24870
        expect($ron->minor())->toBe(24870)
            ->and($ron->currency())->toBe('RON');
    });

    it('rounds halves up, never to even', function (int $minor, string $rate, int $expected) {
        expect(Amount::ofMinor($minor, 'EUR')->convertedAt($rate)->minor())->toBe($expected);
    })->with([
        'x.5 with even integer part → up' => [5, '0.5', 3],     // 2.5 → 3 (banker's rounding would give 2)
        'x.5 with odd integer part → up' => [3, '0.5', 2],      // 1.5 → 2
        '24870.5 → 24871' => [49741, '0.5', 24871],
        'just below half → down' => [1, '0.49999999', 0],
        'just above half → up' => [1, '0.50000001', 1],
        'rate with 8 decimals' => [100000, '4.97531234', 497531],  // 497531.234 → 497531
        'HUF rate per 1 unit' => [123456, '0.01274', 1573],        // 1572.82944 → 1573
    ]);

    it('refuses a zero or negative rate', function (string $rate) {
        Amount::ofMinor(100, 'EUR')->convertedAt($rate);
    })->with(['0', '-4.9750'])->throws(InvalidArgumentException::class);
});

describe('arithmetic and currencies', function () {
    it('adds and subtracts in minor units, past 2^31', function () {
        $a = Amount::ofMinor(2_147_483_647, 'RON');
        $b = Amount::ofMinor(10, 'RON');

        expect($a->plus($b)->minor())->toBe(2_147_483_657)
            ->and($b->minus($a)->minor())->toBe(-2_147_483_637)
            ->and($b->minus($a)->isNegative())->toBeTrue();
    });

    it('refuses to mix currencies', function () {
        Amount::ofMinor(100, 'RON')->plus(Amount::ofMinor(100, 'EUR'));
    })->throws(MoneyMismatchException::class);

    it('supports only RON and the BNR currencies with 2 decimals', function () {
        expect(Amount::isSupportedCurrency('RON'))->toBeTrue()
            ->and(Amount::isSupportedCurrency('eur'))->toBeTrue()
            ->and(Amount::isSupportedCurrency('HUF'))->toBeTrue()
            ->and(Amount::isSupportedCurrency('JPY'))->toBeFalse()   // 0 decimals
            ->and(Amount::isSupportedCurrency('KRW'))->toBeFalse()   // 0 decimals
            ->and(Amount::isSupportedCurrency('KWD'))->toBeFalse()   // 3 decimals
            ->and(Amount::isSupportedCurrency('XYZ'))->toBeFalse()   // unknown
            ->and(Amount::isSupportedCurrency('ARS'))->toBeFalse()   // 2 decimals, but no BNR rate
            ->and(Amount::isSupportedCurrency('XAU'))->toBeFalse();  // published by BNR, not a currency
    });

    it('throws a clear error for an unsupported currency', function () {
        Amount::ofMinor(100, 'JPY');
    })->throws(UnsupportedCurrency::class, 'Unsupported currency: JPY.');

    it('keeps zero, positive and negative apart', function () {
        expect(Amount::zero()->isZero())->toBeTrue()
            ->and(Amount::zero()->currency())->toBe('RON')
            ->and(Amount::ofMinor(1, 'RON')->isPositive())->toBeTrue()
            ->and(Amount::ofMinor(1, 'RON')->equals(Amount::ofMinor(1, 'RON')))->toBeTrue()
            ->and(Amount::ofMinor(1, 'RON')->equals(Amount::ofMinor(1, 'EUR')))->toBeFalse();
    });
});

describe('API serialization', function () {
    it('serializes as { amount_minor, currency, formatted } (docs/domeniu.md §1)', function () {
        expect(json_encode(Amount::ofMinor(123456, 'RON'), JSON_UNESCAPED_UNICODE))
            ->toBe('{"amount_minor":123456,"currency":"RON","formatted":"1.234,56'."\u{00A0}".'lei"}')
            ->and(Amount::ofMinor(4999, 'EUR')->toArray())
            ->toBe(['amount_minor' => 4999, 'currency' => 'EUR', 'formatted' => "49,99\u{00A0}€"]);
    });

    it('keeps amount_minor an integer in JSON', function () {
        $decoded = json_decode((string) json_encode(Amount::ofMinor(5, 'RON')), true);

        expect($decoded['amount_minor'])->toBeInt()->toBe(5);
    });
});

describe('errors never carry amounts (CLAUDE.md §6)', function () {
    it('reports an overflow without the value', function () {
        $sum = Amount::ofMinor(PHP_INT_MAX, 'RON')->plus(Amount::ofMinor(1, 'RON'));

        try {
            $sum->minor();
            test()->fail('expected an overflow');
        } catch (AmountOutOfRange $e) {
            expect($e->getMessage())->toBe('Amount is out of the supported range.')
                ->and($e->getMessage())->not->toContain('9223372036854775808');
        }
    });

    it('reports an overflowing conversion without the value', function () {
        Amount::ofMinor(PHP_INT_MAX, 'EUR')->convertedAt('5');
    })->throws(AmountOutOfRange::class, 'Amount is out of the supported range.');

    it('echoes only well-formed currency codes', function () {
        expect(fn () => Amount::ofMinor(1, 'jpy'))->toThrow(UnsupportedCurrency::class, 'Unsupported currency: JPY.')
            ->and(fn () => Amount::ofMinor(1, "EU\nR<script>"))->toThrow(UnsupportedCurrency::class, 'Unsupported currency.');
    });
});
