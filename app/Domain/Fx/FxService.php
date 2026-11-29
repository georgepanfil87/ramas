<?php

namespace App\Domain\Fx;

use App\Domain\Money\SupportedCurrencies;
use App\Domain\Money\UnsupportedCurrency;
use App\Models\FxRate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * BNR rates on demand, cached in fx_rates (docs/domeniu.md §2; no cron, docs/arhitectura.md §2).
 *
 * rateFor(currency, D):
 * - RON → rate 1.
 * - D in the future (planned transactions) → the latest available rate, `estimated = true`.
 * - Otherwise the most recent rate with rate_date <= D (weekends and holidays fall back to the previous
 *   working day).
 * - The rate is final only once fx_rates holds a rate of that currency dated D or later (M2/2 decision);
 *   until then the file is downloaded — the 10-day file when D is within the last 10 days, else the
 *   year of D (and the year before, when D precedes the first rate of its year) — then upserted.
 *   Each file is requested at most once per 30 minutes.
 * - BNR unreachable (now or at the last attempt, within the 30 minutes) → `pending`, with the most recent
 *   rate on or before D, else the last known one, or none.
 *
 * "Today" for `estimated` is the user's today (users.timezone); for the files it is BNR's, Europe/Bucharest.
 */
final class FxService
{
    public const TIMEZONE = 'Europe/Bucharest';

    /** Days covered by nbrfxrates10days.xml, counted back from today. */
    private const RECENT_DAYS = 10;

    private const FETCH_COOLDOWN_SECONDS = 30 * 60;

    /** BNR publishes yearly files from 2005: nothing older is ever requested. */
    public const FIRST_YEAR = 2005;

    public function __construct(
        private readonly BnrClient $client,
        private readonly BnrXmlParser $parser,
        private readonly Cache $cache,
    ) {}

    /**
     * @param  string  $userTimezone  users.timezone: "today" for `estimated` is the user's today (CLAUDE.md §4).
     *                                File choice and cooldown follow the BNR calendar (Europe/Bucharest).
     */
    public function rateFor(string $currency, CarbonImmutable|string $date, string $userTimezone = self::TIMEZONE): FxQuote
    {
        $currency = strtoupper($currency);
        $day = $this->day($date);

        if (! SupportedCurrencies::contains($currency)) {
            throw UnsupportedCurrency::code($currency);
        }

        if ($currency === SupportedCurrencies::BASE) {
            return FxQuote::base($day);
        }

        // BNR's today decides which rates can exist; the user's today decides whether D is in the future.
        $today = CarbonImmutable::now(self::TIMEZONE)->startOfDay();
        $userToday = CarbonImmutable::now($userTimezone)->toDateString();
        $estimated = $day->toDateString() > $userToday;
        $target = $day->greaterThan($today) ? $today : $day;

        $reachable = $this->isFinal($currency, $target) || $this->refresh($target, $today);

        $rate = $this->latestOnOrBefore($currency, $target);
        if ($rate !== null && $reachable) {
            return FxQuote::bnr($currency, $rate->rate, CarbonImmutable::parse($rate->rate_date), $estimated);
        }

        // A planned (future) transaction stays estimated even while the conversion is pending (§2).

        // BNR could not be asked (or had nothing for D): pending, with the best rate we have —
        // the most recent one on or before D, else the last known one — or none (§2).
        $lastKnown = $rate ?? FxRate::query()->where('currency', $currency)->orderByDesc('rate_date')->first();

        return FxQuote::pending(
            $currency,
            $lastKnown?->rate,
            $lastKnown === null ? null : CarbonImmutable::parse($lastKnown->rate_date),
            $estimated,
        );
    }

    /**
     * The rates around D are loaded: one dated D or later (so the "most recent <= D" can no longer change)
     * and one within the 10 days up to D (so the file covering D was stored, not just a later one).
     * BNR publishes every currency on every working day; holiday gaps are shorter than 10 days.
     */
    private function isFinal(string $currency, CarbonImmutable $day): bool
    {
        $rates = FxRate::query()->where('currency', $currency);

        return (clone $rates)->whereDate('rate_date', '>=', $day->toDateString())->exists()
            && (clone $rates)
                ->whereDate('rate_date', '<=', $day->toDateString())
                ->whereDate('rate_date', '>=', $day->subDays(self::RECENT_DAYS)->toDateString())
                ->exists();
    }

    private function latestOnOrBefore(string $currency, CarbonImmutable $day): ?FxRate
    {
        return FxRate::query()
            ->where('currency', $currency)
            ->whereDate('rate_date', '<=', $day->toDateString())
            ->orderByDesc('rate_date')
            ->first();
    }

    /**
     * Downloads the file(s) that can contain the rate for D.
     * False when BNR could not be reached (now, or at the last attempt within the cooldown).
     */
    private function refresh(CarbonImmutable $day, CarbonImmutable $today): bool
    {
        if ($day->diffInDays($today) < self::RECENT_DAYS) {
            if (! $this->fetch('10days', fn () => $this->client->lastTenDays())) {
                return false;
            }
            if ($this->anyRateOnOrBefore($day)) {
                return true;
            }
        }

        if ($day->year < self::FIRST_YEAR) {
            return false;
        }

        if (! $this->fetch("year-{$day->year}", fn () => $this->client->year($day->year))) {
            return false;
        }

        // D before the first published day of its year (e.g. 1 January): the rate is in the previous year.
        if (! $this->anyRateOnOrBefore($day) && $day->year > self::FIRST_YEAR) {
            $previous = $day->year - 1;

            return $this->fetch("year-{$previous}", fn () => $this->client->year($previous));
        }

        return true;
    }

    /** Any currency: every BNR file lists all currencies for each published day. */
    private function anyRateOnOrBefore(CarbonImmutable $day): bool
    {
        return FxRate::query()
            ->whereDate('rate_date', '<=', $day->toDateString())
            ->whereDate('rate_date', '>=', $day->subDays(self::RECENT_DAYS)->toDateString())
            ->exists();
    }

    /**
     * Downloads and stores one file, at most once per cooldown. Returns whether BNR answered
     * (for a skipped download: whether the last attempt succeeded).
     *
     * @param  callable(): string  $download
     */
    private function fetch(string $file, callable $download): bool
    {
        $attempted = "fx:bnr-attempted:{$file}";
        $failed = "fx:bnr-failed:{$file}";

        if (! $this->cache->add($attempted, true, self::FETCH_COOLDOWN_SECONDS)) {
            return ! $this->cache->has($failed);
        }

        try {
            $rows = $this->parser->parse($download(), CarbonImmutable::now(self::TIMEZONE)->toDateString());
            $this->store($rows);
        } catch (Throwable $e) {
            $this->cache->put($failed, true, self::FETCH_COOLDOWN_SECONDS);
            // Only the file and the error type/reason: no amounts, no user data (CLAUDE.md §6).
            Log::warning('fx.bnr_unavailable', [
                'file' => $file,
                'reason' => $e instanceof BnrUnavailable ? $e->getMessage() : $e::class,
            ]);

            return false;
        }

        $this->cache->forget($failed);

        return true;
    }

    /**
     * All rows of a file in one transaction: never a half-stored file.
     *
     * @param  list<array{currency: string, rate_date: string, rate: string}>  $rows
     */
    private function store(array $rows): void
    {
        $now = now();
        DB::transaction(function () use ($rows, $now): void {
            foreach (array_chunk($rows, 500) as $chunk) {
                FxRate::query()->upsert(
                    array_map(fn (array $row) => $row + ['source' => 'bnr', 'created_at' => $now, 'updated_at' => $now], $chunk),
                    ['currency', 'rate_date'],
                    ['rate', 'source', 'updated_at'],
                );
            }
        });
    }

    private function day(CarbonImmutable|string $date): CarbonImmutable
    {
        // A transaction date is a calendar date (no time): keep the day as given, never shift it by time zone.
        $value = $date instanceof CarbonImmutable ? $date->toDateString() : $date;

        return CarbonImmutable::createFromFormat('!Y-m-d', $value, self::TIMEZONE)
            ?: throw new \InvalidArgumentException('The date must be in Y-m-d format.');
    }
}
