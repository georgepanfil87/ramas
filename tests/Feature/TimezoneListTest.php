<?php

use App\Http\Requests\UpdateSettingsRequest;
use Illuminate\Support\Facades\Validator;

/**
 * S2 offers time zones from resources/js/lib/timezones.ts. Every entry must pass the server rule,
 * otherwise the user could pick a value that the API refuses.
 */
function frontendTimeZones(): array
{
    $source = file_get_contents(base_path('resources/js/lib/timezones.ts'));
    preg_match_all("/^\\s+'([^']+)',$/m", (string) $source, $matches);

    return $matches[1];
}

it('lists only time zones the settings endpoint accepts', function () {
    $zones = frontendTimeZones();
    $rules = ['timezone' => (new UpdateSettingsRequest)->rules()['timezone']];

    $refused = array_values(array_filter(
        $zones,
        fn (string $zone) => Validator::make(['timezone' => $zone], $rules)->fails(),
    ));

    expect($zones)->not->toBeEmpty()
        ->and($refused)->toBe([]);
});

it('contains the default time zone and no duplicates', function () {
    $zones = frontendTimeZones();

    expect($zones)->toContain('Europe/Bucharest')
        ->and(count($zones))->toBe(count(array_unique($zones)));
});
