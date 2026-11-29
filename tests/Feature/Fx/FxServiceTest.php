<?php

use App\Domain\Fx\BnrClient;
use App\Domain\Fx\FxQuote;
use App\Domain\Fx\FxService;
use App\Domain\Money\Amount;
use App\Domain\Money\UnsupportedCurrency;
use App\Models\FxRate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Tests\Fakes\FakeBnrClient;

/** "Today" in the fixtures: Thursday 14 January 2027, after the BNR publication (13:00). */
beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-14 15:00', FxService::TIMEZONE));
    $this->bnr = app(BnrClient::class);
    expect($this->bnr)->toBeInstanceOf(FakeBnrClient::class);
    $this->fx = app(FxService::class);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('uses the rate of the day on a working day', function () {
    $quote = $this->fx->rateFor('EUR', '2027-01-12');

    expect($quote->rate)->toBe('4.97800000')
        ->and($quote->rateDate?->toDateString())->toBe('2027-01-12')
        ->and($quote->source)->toBe('bnr')
        ->and($quote->status)->toBe('ok')
        ->and($quote->estimated)->toBeFalse()
        ->and($this->bnr->calls)->toBe(['10days']);
});

it('uses Friday\'s rate on a weekend', function () {
    $quote = $this->fx->rateFor('EUR', '2027-01-10'); // Sunday

    expect($quote->rateDate?->toDateString())->toBe('2027-01-08')
        ->and($quote->rate)->toBe('4.97620000')
        ->and($quote->status)->toBe('ok');
});

it('uses the previous working day on a public holiday (docs/domeniu.md §9: 49,99 EUR → 24870)', function () {
    $quote = $this->fx->rateFor('EUR', '2027-01-06'); // Bobotează

    expect($quote->rateDate?->toDateString())->toBe('2027-01-05')
        ->and($quote->rate)->toBe('4.97500000')
        ->and($quote->toBase(Amount::ofMinor(4999, 'EUR'))?->minor())->toBe(24870);
});

it('stores and uses HUF per 1 unit (multiplier 100)', function () {
    $quote = $this->fx->rateFor('HUF', '2027-01-05');

    expect($quote->rate)->toBe('0.01274000')
        ->and(FxRate::query()->where('currency', 'HUF')->whereDate('rate_date', '2027-01-05')->value('rate'))->toBe('0.01274000')
        // 1.000,00 HUF × 0.01274 = 12,74 lei
        ->and($quote->toBase(Amount::ofMinor(100000, 'HUF'))?->minor())->toBe(1274);
});

it('downloads the yearly file for an old date', function () {
    $quote = $this->fx->rateFor('EUR', '2026-03-14'); // Saturday, long before the 10-day window

    expect($quote->rateDate?->toDateString())->toBe('2026-03-13')
        ->and($quote->rate)->toBe('4.96600000')
        ->and($this->bnr->calls)->toBe(['year-2026']);
});

it('falls back to the previous year before the first rate of the year (1 January)', function () {
    $quote = $this->fx->rateFor('EUR', '2026-01-01');

    expect($quote->rateDate?->toDateString())->toBe('2025-12-31')
        ->and($quote->rate)->toBe('4.96900000')
        ->and($this->bnr->calls)->toBe(['year-2026', 'year-2025']);
});

it('saves the conversion as pending when BNR is unavailable, without any known rate', function () {
    Log::spy();
    $this->bnr->unavailable();

    $quote = $this->fx->rateFor('EUR', '2027-01-12');

    expect($quote->status)->toBe('pending')
        ->and($quote->isPending())->toBeTrue()
        ->and($quote->rate)->toBeNull()
        ->and($quote->toBase(Amount::ofMinor(4999, 'EUR')))->toBeNull();

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $message === 'fx.bnr_unavailable'
        && $context['file'] === '10days'
        && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), '4999'));
});

it('stays pending, with the most recent rate on or before D, while BNR is down', function () {
    FxRate::query()->create(['currency' => 'EUR', 'rate_date' => '2026-12-31', 'rate' => '4.97120000', 'source' => 'bnr']);
    $this->bnr->unavailable();

    $quote = $this->fx->rateFor('EUR', '2027-01-12');

    expect($quote->status)->toBe('pending')
        ->and($quote->rateDate?->toDateString())->toBe('2026-12-31')
        // 4999 × 4.9712 = 24851.0288 → 24851
        ->and($quote->toBase(Amount::ofMinor(4999, 'EUR'))?->minor())->toBe(24851);

    // Within the 30 minutes BNR is not asked again, and the conversion stays pending.
    expect($this->fx->rateFor('EUR', '2027-01-12')->status)->toBe('pending')
        ->and($this->bnr->calls)->toBe(['10days']);
});

it('uses the last known rate when BNR is down and nothing on or before D is cached', function () {
    FxRate::query()->create(['currency' => 'EUR', 'rate_date' => '2027-01-14', 'rate' => '4.98010000', 'source' => 'bnr']);
    $this->bnr->unavailable();

    $quote = $this->fx->rateFor('EUR', '2026-03-14');

    expect($quote->status)->toBe('pending')
        ->and($quote->rate)->toBe('4.98010000')
        ->and($quote->rateDate?->toDateString())->toBe('2027-01-14')
        // 4999 × 4.9801 = 24895.5199 → 24896
        ->and($quote->toBase(Amount::ofMinor(4999, 'EUR'))?->minor())->toBe(24896);
});

it('treats an unreadable file like an unavailable BNR', function () {
    $this->bnr->serve('10days', 'invalid.xml');

    expect($this->fx->rateFor('EUR', '2027-01-12')->status)->toBe('pending')
        ->and(FxRate::query()->count())->toBe(0);
});

it('does not download again once the rate for D is final', function () {
    $this->fx->rateFor('EUR', '2027-01-12');
    $this->fx->rateFor('EUR', '2027-01-10');
    $this->fx->rateFor('USD', '2027-01-11');

    expect($this->bnr->calls)->toBe(['10days']);
});

it('asks BNR again for today at most once per 30 minutes until today\'s rate is published', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-15 10:00', FxService::TIMEZONE)); // before 13:00

    $quote = $this->fx->rateFor('EUR', '2027-01-15');
    expect($quote->rateDate?->toDateString())->toBe('2027-01-14')
        ->and($quote->status)->toBe('ok');

    $this->fx->rateFor('EUR', '2027-01-15');
    expect($this->bnr->calls)->toBe(['10days']);

    $this->travel(31)->minutes();
    $this->fx->rateFor('EUR', '2027-01-15');
    expect($this->bnr->calls)->toBe(['10days', '10days']);
});

it('estimates future dates with the latest rate (planned transactions)', function () {
    $quote = $this->fx->rateFor('EUR', '2027-02-10');

    expect($quote->estimated)->toBeTrue()
        ->and($quote->rateDate?->toDateString())->toBe('2027-01-14')
        ->and($quote->rate)->toBe('4.98010000');
});

it('uses rate 1 for RON without calling BNR', function () {
    $quote = $this->fx->rateFor('RON', '2027-01-12');

    expect($quote->rate)->toBe('1')
        ->and($quote->source)->toBe('bnr')
        ->and($quote->status)->toBe('ok')
        ->and($quote->toBase(Amount::ofMinor(123456, 'RON'))?->minor())->toBe(123456)
        ->and($this->bnr->calls)->toBe([]);
});

it('refuses currencies without a BNR rate', function () {
    $this->fx->rateFor('ARS', '2027-01-12');
})->throws(UnsupportedCurrency::class);

it('keeps a manual rate exactly as typed (never overwritten by BNR)', function () {
    $quote = FxQuote::manual('eur', '4.9', CarbonImmutable::parse('2027-01-12'));

    expect($quote->source)->toBe('manual')
        ->and($quote->status)->toBe('ok')
        ->and($quote->currency)->toBe('EUR')
        ->and($quote->rate)->toBe('4.90000000')
        ->and($quote->toBase(Amount::ofMinor(4999, 'EUR'))?->minor())->toBe(24495) // 24495.1 → 24495
        ->and($this->bnr->calls)->toBe([]);
});

it('rejects an invalid manual rate', function (string $rate) {
    FxQuote::manual('EUR', $rate, CarbonImmutable::parse('2027-01-12'));
})->with(['0', '-4.97', 'abc', '4.123456789'])->throws(InvalidArgumentException::class);

it('refuses to convert an amount in another currency than the quote', function () {
    $this->fx->rateFor('EUR', '2027-01-12')->toBase(Amount::ofMinor(100, 'USD'));
})->throws(InvalidArgumentException::class);

it('still downloads the yearly file for an old date after the 10-day file was loaded', function () {
    $this->fx->rateFor('EUR', '2027-01-12');
    $quote = $this->fx->rateFor('EUR', '2026-03-14');

    expect($quote->status)->toBe('ok')
        ->and($quote->rateDate?->toDateString())->toBe('2026-03-13')
        ->and($this->bnr->calls)->toBe(['10days', 'year-2026']);
});

it('uses 4,9750 for EUR on 2026-10-01 (docs/domeniu.md §9 fixture)', function () {
    $quote = $this->fx->rateFor('EUR', '2026-10-01');

    expect($quote->rate)->toBe('4.97500000')
        ->and($quote->toBase(Amount::ofMinor(4999, 'EUR'))?->minor())->toBe(24870);
});

it('keeps a future date estimated while BNR is down', function () {
    FxRate::query()->create(['currency' => 'EUR', 'rate_date' => '2027-01-13', 'rate' => '4.97900000', 'source' => 'bnr']);
    $this->bnr->unavailable();

    $quote = $this->fx->rateFor('EUR', '2027-02-10');

    expect($quote->status)->toBe('pending')
        ->and($quote->estimated)->toBeTrue()
        ->and($quote->rate)->toBe('4.97900000');
});

it('decides "estimated" with the user\'s today (users.timezone, CLAUDE.md §4)', function () {
    // BNR time: Thursday 14 January 15:00. Kiritimati (UTC+14) is already on Friday 15; Los Angeles still on the 14th.
    $ahead = $this->fx->rateFor('EUR', '2027-01-15', 'Pacific/Kiritimati');
    $behind = $this->fx->rateFor('EUR', '2027-01-15', 'America/Los_Angeles');

    expect($ahead->estimated)->toBeFalse()
        ->and($behind->estimated)->toBeTrue()
        // Either way the rate is the latest BNR has published: Thursday 14.
        ->and($ahead->rateDate?->toDateString())->toBe('2027-01-14')
        ->and($behind->rateDate?->toDateString())->toBe('2027-01-14');
});

it('does not accept BGN any more (euro since 2026)', function () {
    $this->fx->rateFor('BGN', '2027-01-12');
})->throws(UnsupportedCurrency::class);

it('never asks BNR for years before its first yearly file', function () {
    $quote = $this->fx->rateFor('EUR', '1900-01-01');

    expect($quote->status)->toBe('pending')
        ->and($quote->rate)->toBeNull()
        ->and($this->bnr->calls)->toBe([]);
});

it('treats a file with an out-of-range rate as unavailable and stores nothing from it', function () {
    $this->bnr->serve('10days', 'out-of-range.xml');

    expect($this->fx->rateFor('EUR', '2027-01-12')->status)->toBe('pending')
        ->and(FxRate::query()->count())->toBe(0);
});
