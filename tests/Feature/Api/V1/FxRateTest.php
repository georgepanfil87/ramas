<?php

use App\Domain\Fx\BnrClient;
use App\Domain\Fx\FxService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Tests\Fakes\FakeBnrClient;

use function Pest\Laravel\actingAs;

/** GET /api/v1/fx/rate (M2/5): the rate a transaction would get, for the T4 preview. */
beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-14 15:00', FxService::TIMEZONE));
    $this->user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('gives the rate a transaction of that day would get (holiday → previous working day)', function () {
    actingAs($this->user)
        ->getJson('/api/v1/fx/rate?currency=eur&date=2027-01-06')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson(['data' => [
            'currency' => 'EUR',
            'date' => '2027-01-06',
            'rate' => '4.97500000',
            'rate_date' => '2027-01-05',
            'source' => 'bnr',
            'status' => 'ok',
            'estimated' => false,
        ]]);
});

it('gives 1 for RON without asking BNR', function () {
    actingAs($this->user)->getJson('/api/v1/fx/rate?currency=RON&date=2027-01-06')
        ->assertOk()
        ->assertJsonPath('data.rate', '1')
        ->assertJsonPath('data.status', 'ok');

    expect(app(BnrClient::class)->calls)->toBe([]);
});

it('marks a future date as estimated, with the latest rate', function () {
    actingAs($this->user)->getJson('/api/v1/fx/rate?currency=EUR&date=2027-02-01')
        ->assertOk()
        ->assertJsonPath('data.rate', '4.98010000')
        ->assertJsonPath('data.estimated', true);
});

it('answers pending without a rate when BNR is down', function () {
    /** @var FakeBnrClient $bnr */
    $bnr = app(BnrClient::class);
    $bnr->unavailable();

    actingAs($this->user)->getJson('/api/v1/fx/rate?currency=EUR&date=2027-01-06')
        ->assertOk()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.rate', null);
});

it('validates the currency and the date', function (string $query, string $field) {
    actingAs($this->user)->getJson('/api/v1/fx/rate'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['?date=2027-01-06', 'currency'],
    ['?currency=XYZ&date=2027-01-06', 'currency'],
    ['?currency=JPY&date=2027-01-06', 'currency'],
    ['?currency=EUR', 'date'],
    ['?currency=EUR&date=06.01.2027', 'date'],
    ['?currency=EUR&date=2004-12-31', 'date'],
]);

it('answers 401 without a session and 403 to an unverified user', function () {
    $this->getJson('/api/v1/fx/rate?currency=EUR&date=2027-01-06')->assertUnauthorized();
    actingAs(User::factory()->unverified()->create())->getJson('/api/v1/fx/rate?currency=EUR&date=2027-01-06')->assertForbidden();
});
