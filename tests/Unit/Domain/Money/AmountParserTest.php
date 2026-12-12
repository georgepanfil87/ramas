<?php

use App\Domain\Money\AmountParser;

/** Same cases as parseToMinor in resources/js/lib/money.test.ts (docs/domeniu.md §1, M2/1 decisions). */
it('parses the accepted notations into minor units', function (string $input, int $minor) {
    expect(AmountParser::toMinor($input))->toBe($minor);
})->with([
    'comma decimals' => ['1234,56', 123456],
    'grouped with dots' => ['1.234,56', 123456],
    'grouped with spaces' => ['1 234,56', 123456],
    'dot decimals' => ['1234.56', 123456],
    'integer' => ['1234', 123400],
    'dot + 3 digits = thousands' => ['1.234', 123400],
    'two groups' => ['12.345', 1234500],
    'one decimal' => ['49,9', 4990],
    'below one leu' => ['0,50', 50],
    'one ban' => ['0,01', 1],
    'trimmed' => ['  49,99 ', 4999],
    'largest' => ['9.999.999.999.999,99', 999_999_999_999_999],
]);

it('rejects everything else', function (string $input) {
    expect(AmountParser::toMinor($input))->toBeNull();
})->with([
    'three decimals' => ['12,345'],
    'four decimals with a dot' => ['1.2345'],
    'negative' => ['-5'],
    'zero' => ['0'],
    'zero with decimals' => ['0,00'],
    'text' => ['Kaufland'],
    'empty' => [''],
    'mixed separators' => ['1,234.56'],
    'misplaced dots' => ['12.34.56'],
    'two commas' => ['1,2,3'],
    'too many digits' => ['99999999999999'],
]);
