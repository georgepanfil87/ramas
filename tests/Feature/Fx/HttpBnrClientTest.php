<?php

use App\Domain\Fx\BnrUnavailable;
use App\Domain\Fx\HttpBnrClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** The real HTTP client, against Http::fake (no network: stray requests are blocked in TestCase). */
function httpBnrClient(): HttpBnrClient
{
    return new HttpBnrClient(app(HttpFactory::class), 'https://www.bnr.ro', 5);
}

it('downloads the 10-day file from bnr.ro', function () {
    Http::fake(['https://www.bnr.ro/nbrfxrates10days.xml' => Http::response('<DataSet/>', 200)]);

    expect(httpBnrClient()->lastTenDays())->toBe('<DataSet/>');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://www.bnr.ro/nbrfxrates10days.xml'
        && $request->method() === 'GET');
});

it('downloads the yearly file from bnr.ro', function () {
    Http::fake(['https://www.bnr.ro/files/xml/years/nbrfxrates2026.xml' => Http::response('<DataSet/>', 200)]);

    expect(httpBnrClient()->year(2026))->toBe('<DataSet/>');
});

it('turns HTTP errors into BnrUnavailable', function (int $status) {
    Http::fake(['https://www.bnr.ro/*' => Http::response('down', $status)]);

    httpBnrClient()->lastTenDays();
})->with([404, 500, 503])->throws(BnrUnavailable::class);

it('turns timeouts and connection errors into BnrUnavailable', function () {
    Http::fake(fn () => throw new ConnectionException('Operation timed out after 5000 milliseconds'));

    httpBnrClient()->year(2027);
})->throws(BnrUnavailable::class, 'BNR rates unavailable: connection failed.');

it('refuses a response larger than any BNR file', function () {
    Http::fake(['https://www.bnr.ro/*' => Http::response(str_repeat('x', 5 * 1024 * 1024 + 1), 200)]);

    httpBnrClient()->lastTenDays();
})->throws(BnrUnavailable::class, 'BNR rates unavailable: response too large.');

it('is wired with the BNR_TIMEOUT_SECONDS timeout from the configuration', function () {
    expect(config('services.bnr.timeout'))->toBe(5)
        ->and(config('services.bnr.base_url'))->toBe('https://www.bnr.ro');
});
