<?php

use App\Domain\Money\SupportedCurrencies;

/** The currency selector (resources/js/lib/currencies.ts) offers exactly what the API accepts. */
it('mirrors SupportedCurrencies in the frontend list', function () {
    preg_match_all("/^\\s+'([A-Z]{3})',$/m", (string) file_get_contents(base_path('resources/js/lib/currencies.ts')), $matches);

    expect($matches[1])->toBe(SupportedCurrencies::ALL);
});
