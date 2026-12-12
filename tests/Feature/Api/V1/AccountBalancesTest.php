<?php

use App\Domain\Fx\BnrClient;
use App\Domain\Fx\FxService;
use App\Domain\Money\AccountBalances;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

/**
 * Account balances (M2, step 6): opening balance + confirmed flows after opening_date, in the account's
 * currency (income +, expense −, transfer − on the source, + counter amount on the destination), and the
 * RON equivalent at the latest BNR rate. "Today" is 14 January 2027, as in the BNR fixtures.
 */
beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-14 15:00', FxService::TIMEZONE));

    $this->user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
    $opening = ['opening_date' => '2026-10-01'];
    $this->card = Account::factory()->for($this->user)->create(['name' => 'Card salariu', 'currency' => 'RON', 'opening_balance_minor' => 164000] + $opening);
    $this->revolut = Account::factory()->for($this->user)->create(['name' => 'Revolut EUR', 'currency' => 'EUR', 'opening_balance_minor' => 4999] + $opening);
    $this->savings = Account::factory()->for($this->user)->create(['name' => 'Economii', 'type' => 'savings', 'currency' => 'RON', 'opening_balance_minor' => 800000] + $opening);
    $this->food = Category::factory()->for($this->user)->create(['kind' => 'expense']);
    $this->salary = Category::factory()->for($this->user)->income()->create();
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

function postTransaction(array $payload): array
{
    return actingAs(test()->user)->postJson('/api/v1/transactions', $payload)->assertCreated()->json('data');
}

function spendFrom(Account $account, int $minor, string $on): array
{
    return postTransaction(['kind' => 'expense', 'occurred_on' => $on, 'amount_minor' => $minor, 'account_id' => $account->id, 'category_id' => test()->food->id]);
}

function balancesByName(): array
{
    return collect(actingAs(test()->user)->getJson('/api/v1/accounts')->assertOk()->json('data'))
        ->mapWithKeys(fn (array $a) => [$a['name'] => $a['balance']['amount_minor']])
        ->all();
}

it('adds income, subtracts expenses and moves transfers between RON accounts', function () {
    postTransaction(['kind' => 'income', 'occurred_on' => '2027-01-08', 'amount_minor' => 650000, 'account_id' => $this->card->id, 'category_id' => $this->salary->id]);
    spendFrom($this->card, 23045, '2027-01-09');
    postTransaction(['kind' => 'transfer', 'occurred_on' => '2027-01-08', 'amount_minor' => 50000, 'account_id' => $this->card->id, 'counter_account_id' => $this->savings->id]);
    spendFrom($this->revolut, 4999, '2027-01-06');

    // 1.640,00 + 6.500,00 − 230,45 − 500,00 = 7.409,55; Economii 8.000,00 + 500,00; Revolut 49,99 € − 49,99 €.
    expect(balancesByName())->toBe(['Card salariu' => 740955, 'Revolut EUR' => 0, 'Economii' => 850000]);
});

it('moves a transfer between currencies with the amount sent and the amount received', function () {
    // 500,00 lei → 100,50 € (BNR 4,9750 on 6 January).
    postTransaction(['kind' => 'transfer', 'occurred_on' => '2027-01-06', 'amount_minor' => 50000, 'account_id' => $this->card->id, 'counter_account_id' => $this->revolut->id]);
    // 20,00 € → 99,00 lei, typed by the user.
    postTransaction(['kind' => 'transfer', 'occurred_on' => '2027-01-12', 'amount_minor' => 2000, 'account_id' => $this->revolut->id, 'counter_account_id' => $this->savings->id, 'counter_amount_minor' => 9900]);

    expect(balancesByName())->toBe([
        'Card salariu' => 164000 - 50000,
        'Revolut EUR' => 4999 + 10050 - 2000,
        'Economii' => 800000 + 9900,
    ]);
});

it('counts only confirmed transactions: planned and skipped ones do not move the balance', function () {
    spendFrom($this->card, 20000, '2027-01-15'); // planned (after today)
    $skipped = spendFrom($this->card, 30000, '2027-01-10');
    Transaction::query()->forUser($this->user)->whereKey($skipped['id'])->update(['status' => 'skipped']);

    expect(balancesByName()['Card salariu'])->toBe(164000);
});

it('counts only transactions after opening_date: the opening balance already includes that day', function () {
    $new = Account::factory()->for($this->user)->create(['name' => 'Numerar', 'currency' => 'RON', 'opening_balance_minor' => 18000, 'opening_date' => '2027-01-10']);

    spendFrom($new, 1000, '2027-01-09'); // before: already in "Sold actual"
    spendFrom($new, 2000, '2027-01-10'); // the opening day: already in "Sold actual"
    spendFrom($new, 4000, '2027-01-11'); // after: counts
    postTransaction(['kind' => 'transfer', 'occurred_on' => '2027-01-10', 'amount_minor' => 5000, 'account_id' => $this->card->id, 'counter_account_id' => $new->id]);

    expect(balancesByName()['Numerar'])->toBe(18000 - 4000)
        // The card opened earlier: its side of the same transfer counts.
        ->and(balancesByName()['Card salariu'])->toBe(164000 - 5000);
});

it('may go below zero (e.g. a credit card), shown with a minus sign', function () {
    spendFrom($this->card, 200000, '2027-01-12');

    actingAs($this->user)->getJson("/api/v1/accounts/{$this->card->id}")
        ->assertOk()
        ->assertJsonPath('data.balance', ['amount_minor' => -36000, 'currency' => 'RON', 'formatted' => "-360,00\u{00A0}lei"]);
});

it('computes every balance in one aggregated query', function () {
    Account::factory()->count(5)->for($this->user)->create(['opening_date' => '2026-10-01']);
    spendFrom($this->card, 1000, '2027-01-12');
    postTransaction(['kind' => 'transfer', 'occurred_on' => '2027-01-12', 'amount_minor' => 5000, 'account_id' => $this->card->id, 'counter_account_id' => $this->savings->id]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $balances = AccountBalances::forUser($this->user);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toHaveCount(1)
        ->and($balances)->toHaveCount(8)
        ->and($balances[$this->card->id])->toBe(164000 - 1000 - 5000)
        ->and($balances[$this->savings->id])->toBe(800000 + 5000);
});

it('shows each balance in RON at the latest BNR rate, and the total of the active accounts', function () {
    $archived = Account::factory()->for($this->user)->create(['name' => 'Vechi', 'currency' => 'RON', 'opening_balance_minor' => 100000, 'opening_date' => '2026-10-01', 'archived_at' => now()]);

    $response = actingAs($this->user)->getJson('/api/v1/accounts?with_archived=1')->assertOk();
    $revolut = collect($response->json('data'))->firstWhere('name', 'Revolut EUR');

    // 49,99 € × 4,9801 (14 January) = 248,955… → 248,96 lei
    expect($revolut['balance'])->toBe(['amount_minor' => 4999, 'currency' => 'EUR', 'formatted' => "49,99\u{00A0}€"])
        ->and($revolut['balance_base'])->toBe(['amount_minor' => 24896, 'currency' => 'RON', 'formatted' => "248,96\u{00A0}lei"])
        ->and($revolut['balance_fx'])->toBe(['rate' => '4.98010000', 'rate_date' => '2027-01-14', 'status' => 'ok'])
        ->and(collect($response->json('data'))->firstWhere('name', 'Card salariu')['balance_fx'])->toBeNull()
        ->and(collect($response->json('data'))->firstWhere('id', $archived->id)['balance']['amount_minor'])->toBe(100000);

    // 1.640,00 + 248,96 + 8.000,00; the archived account is left out.
    expect($response->json('meta.total'))->toBe([
        'amount' => ['amount_minor' => 988896, 'currency' => 'RON', 'formatted' => "9.888,96\u{00A0}lei"],
        'complete' => true,
        'rates' => [['currency' => 'EUR', 'rate' => '4.98010000', 'rate_date' => '2027-01-14', 'status' => 'ok']],
    ]);
});

it('marks the total incomplete when a foreign balance has no rate yet', function () {
    app(BnrClient::class)->unavailable();

    actingAs($this->user)->getJson('/api/v1/accounts')
        ->assertOk()
        ->assertJsonPath('meta.total.complete', false)
        ->assertJsonPath('meta.total.amount.amount_minor', 164000 + 800000)
        ->assertJsonPath('meta.total.rates.0.status', 'pending');
});

it('never counts another user\'s rows, even one pointing at this user\'s account', function () {
    $intruder = User::factory()->create();
    // A row that could only exist through a bug: another user's transaction on this user's account.
    DB::table('transactions')->insert([
        'id' => strtolower((string) Str::ulid()), 'user_id' => $intruder->id, 'account_id' => $this->card->id,
        'kind' => 'expense', 'occurred_on' => '2027-01-12', 'amount_minor' => 99900, 'currency' => 'RON',
        'fx_rate' => '1', 'fx_source' => 'bnr', 'fx_status' => 'ok', 'amount_base_minor' => 99900,
        'status' => 'confirmed', 'source' => 'manual', 'created_at' => now(), 'updated_at' => now(),
    ]);

    // And another user's transfer whose destination is this user's account.
    $theirs = Account::factory()->for($intruder)->create(['opening_date' => '2026-10-01']);
    DB::table('transactions')->insert([
        'id' => strtolower((string) Str::ulid()), 'user_id' => $intruder->id, 'account_id' => $theirs->id,
        'counter_account_id' => $this->card->id, 'counter_amount_minor' => 77700,
        'kind' => 'transfer', 'occurred_on' => '2027-01-12', 'amount_minor' => 77700, 'currency' => 'RON',
        'fx_rate' => '1', 'fx_source' => 'bnr', 'fx_status' => 'ok', 'amount_base_minor' => 77700,
        'status' => 'confirmed', 'source' => 'manual', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(balancesByName()['Card salariu'])->toBe(164000)
        ->and(AccountBalances::forUser($intruder))->toBe([$theirs->id => -77700]);

    $this->assertIsolated($this->card, 'GET', "/api/v1/accounts/{$this->card->id}", [], $intruder);
});
