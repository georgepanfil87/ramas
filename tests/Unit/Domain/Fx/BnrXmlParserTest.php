<?php

use App\Domain\Fx\BnrUnavailable;
use App\Domain\Fx\BnrXmlParser;

function bnrFixture(string $name): string
{
    return (string) file_get_contents(__DIR__.'/../../../Fixtures/bnr/'.$name);
}

/**
 * @param  list<array{currency: string, rate_date: string, rate: string}>  $rows
 */
function rateOf(array $rows, string $currency, string $date): ?string
{
    foreach ($rows as $row) {
        if ($row['currency'] === $currency && $row['rate_date'] === $date) {
            return $row['rate'];
        }
    }

    return null;
}

it('reads every day and currency of the 10-day file', function () {
    $rows = (new BnrXmlParser)->parse(bnrFixture('nbrfxrates10days.xml'));

    // 9 published days × 3 supported currencies (EUR, USD, HUF).
    expect($rows)->toHaveCount(27)
        ->and(rateOf($rows, 'EUR', '2027-01-05'))->toBe('4.97500000')
        ->and(rateOf($rows, 'USD', '2027-01-14'))->toBe('4.36720000');
});

it('applies the multiplier: HUF 1.2740 per 100 is 0.01274 per 1', function () {
    $rows = (new BnrXmlParser)->parse(bnrFixture('nbrfxrates10days.xml'));

    expect(rateOf($rows, 'HUF', '2027-01-05'))->toBe('0.01274000');
});

it('skips currencies that are not supported (JPY: 0 decimals, XAU: not a currency)', function () {
    $currencies = array_unique(array_column((new BnrXmlParser)->parse(bnrFixture('nbrfxrates2026.xml')), 'currency'));

    expect(array_values($currencies))->toBe(['EUR', 'USD', 'HUF']);
});

it('rounds a rate divided by its multiplier HALF_UP to 8 decimals', function () {
    $xml = '<DataSet xmlns="http://www.bnr.ro/xsd"><Body><Cube date="2027-01-05"><Rate currency="HUF" multiplier="100">1.23456789</Rate></Cube></Body></DataSet>';

    // 1.23456789 / 100 = 0.0123456789 → 0.01234568
    expect((new BnrXmlParser)->parse($xml)[0]['rate'])->toBe('0.01234568');
});

it('rejects a file that is not a BNR rates file', function (string $xml) {
    (new BnrXmlParser)->parse($xml);
})->with([
    'HTML error page' => [bnrFixture('invalid.xml')],
    'empty' => [''],
    'no cubes' => ['<DataSet xmlns="http://www.bnr.ro/xsd"><Body/></DataSet>'],
    'zero rate' => ['<DataSet><Body><Cube date="2027-01-05"><Rate currency="EUR">0</Rate></Cube></Body></DataSet>'],
    'text rate' => ['<DataSet><Body><Cube date="2027-01-05"><Rate currency="EUR">n/a</Rate></Cube></Body></DataSet>'],
    'bad date' => ['<DataSet><Body><Cube date="2027-02-30"><Rate currency="EUR">4.97</Rate></Cube></Body></DataSet>'],
])->throws(BnrUnavailable::class);

it('never resolves external entities', function () {
    $xml = '<?xml version="1.0"?><!DOCTYPE d [<!ENTITY x SYSTEM "file:///etc/hostname">]>'
        .'<DataSet><Body><Cube date="2027-01-05"><Rate currency="EUR">&x;</Rate></Cube></Body></DataSet>';

    expect(fn () => (new BnrXmlParser)->parse($xml))->toThrow(BnrUnavailable::class);
});

it('refuses any DTD, including entity expansion ("billion laughs")', function () {
    $entities = '<!ENTITY a "aaaaaaaaaa">';
    foreach (range('b', 'j') as $name) {
        $previous = chr(ord($name) - 1);
        $entities .= '<!ENTITY '.$name.' "'.str_repeat("&{$previous};", 10).'">';
    }
    $xml = '<?xml version="1.0"?><!DOCTYPE d ['.$entities.']>'
        .'<DataSet><Body><Cube date="2027-01-05"><Rate currency="EUR">&j;</Rate></Cube></Body></DataSet>';

    $start = microtime(true);
    expect(fn () => (new BnrXmlParser)->parse($xml))->toThrow(BnrUnavailable::class, 'unexpected DTD in file')
        ->and(microtime(true) - $start)->toBeLessThan(0.5);
});

it('ignores days published after "today" (a source error)', function () {
    $xml = '<DataSet><Body><Cube date="2027-01-14"><Rate currency="EUR">4.98</Rate></Cube>'
        .'<Cube date="2027-03-01"><Rate currency="EUR">9.99</Rate></Cube></Body></DataSet>';

    expect(array_column((new BnrXmlParser)->parse($xml, '2027-01-14'), 'rate_date'))->toBe(['2027-01-14']);
});

it('refuses rates that do not fit decimal(18,8) or round to zero', function (string $rate, string $multiplier) {
    $xml = "<DataSet><Body><Cube date=\"2027-01-05\"><Rate currency=\"EUR\" multiplier=\"{$multiplier}\">{$rate}</Rate></Cube></Body></DataSet>";

    (new BnrXmlParser)->parse($xml);
})->with([
    'too large' => ['10000000000', '1'],
    'rounds to zero' => ['1', '1000000000'],
])->throws(BnrUnavailable::class, 'rate out of range in file');
