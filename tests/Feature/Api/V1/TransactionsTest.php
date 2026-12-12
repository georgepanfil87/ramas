<?php

use App\Domain\Fx\BnrClient;
use App\Domain\Fx\FxService;
use App\Models\Account;
use App\Models\Category;
use App\Models\FxRate;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Tests\Fakes\FakeBnrClient;

use function Pest\Laravel\actingAs;

/**
 * /api/v1/transactions (M2/4). "Today" is Thursday 14 January 2027, 15:00 in Bucharest, as in the BNR
 * fixtures (tests/Fixtures/bnr) and the canonical scenario (docs/domeniu.md §9).
 */
beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-14 15:00', FxService::TIMEZONE));

    $this->user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
    $this->card = Account::factory()->for($this->user)->create(['name' => 'Card salariu', 'currency' => 'RON']);
    $this->revolut = Account::factory()->for($this->user)->create(['name' => 'Revolut EUR', 'currency' => 'EUR']);
    $this->savings = Account::factory()->for($this->user)->create(['name' => 'Economii', 'type' => 'savings', 'currency' => 'RON']);
    $this->food = Category::factory()->for($this->user)->create(['name' => 'Alimente', 'kind' => 'expense', 'icon' => 'shopping-cart']);
    $this->travel = Category::factory()->for($this->user)->create(['name' => 'Călătorii', 'kind' => 'expense']);
    $this->salary = Category::factory()->for($this->user)->income()->create(['name' => 'Salariu']);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

function bnr(): FakeBnrClient
{
    /** @var FakeBnrClient */
    return app(BnrClient::class);
}

/** BNR comes back: a fresh fake and no remembered failure (the 30-minute cooldown, FxService). */
function bnrBackOnline(): void
{
    app()->instance(BnrClient::class, new FakeBnrClient);
    Cache::flush();
}

function expense(array $overrides = []): array
{
    return array_merge([
        'kind' => 'expense',
        'occurred_on' => '2027-01-09',
        'amount_minor' => 23045,
        'account_id' => test()->card->id,
        'category_id' => test()->food->id,
        'merchant' => 'Kaufland',
    ], $overrides);
}

function transfer(array $overrides = []): array
{
    return array_merge([
        'kind' => 'transfer',
        'occurred_on' => '2027-01-08',
        'amount_minor' => 50000,
        'account_id' => test()->card->id,
        'counter_account_id' => test()->savings->id,
    ], $overrides);
}

function createTransaction(array $payload): array
{
    return actingAs(test()->user)->postJson('/api/v1/transactions', $payload)->assertCreated()->json('data');
}

function listIds(string $query = ''): array
{
    return array_column(actingAs(test()->user)->getJson('/api/v1/transactions'.$query)->assertOk()->json('data'), 'id');
}

describe('create', function () {
    it('creates a RON expense, with the exact JSON shape', function () {
        $response = actingAs($this->user)
            ->postJson('/api/v1/transactions', expense(['notes' => 'cumpărături săptămânale']))
            ->assertCreated()
            ->assertHeader('Cache-Control', 'no-store, private');

        $data = $response->json('data');
        expect(Arr::except($data, ['id', 'created_at', 'updated_at']))->toBe([
            'kind' => 'expense',
            'status' => 'confirmed',
            'source' => 'manual',
            'occurred_on' => '2027-01-09',
            'amount' => ['amount_minor' => 23045, 'currency' => 'RON', 'formatted' => "230,45\u{00A0}lei"],
            'counter_amount' => null,
            'amount_base' => ['amount_minor' => 23045, 'currency' => 'RON', 'formatted' => "230,45\u{00A0}lei"],
            'fx' => ['rate' => '1.00000000', 'rate_date' => '2027-01-09', 'source' => 'bnr', 'status' => 'ok', 'estimated' => false],
            'account' => ['id' => $this->card->id, 'name' => 'Card salariu', 'currency' => 'RON', 'archived' => false],
            'counter_account' => null,
            'category' => ['id' => $this->food->id, 'name' => 'Alimente', 'kind' => 'expense', 'icon' => 'shopping-cart', 'color' => '#5B8F63', 'archived' => false],
            'description' => null,
            'merchant' => 'Kaufland',
            'notes' => 'cumpărături săptămânale',
            'installment_number' => null,
        ])->and($data['id'])->toBeString()->toHaveLength(26)
            // RON never asks BNR (§2).
            ->and(bnr()->calls)->toBe([]);

        $stored = Transaction::query()->forUser($this->user)->sole();
        expect($stored->user_id)->toBe($this->user->id)
            ->and($stored->currency)->toBe('RON')
            ->and($stored->amount_base_minor)->toBe(23045);
    });

    it('converts 49,99 EUR from 2027-01-06 at 4,9750 into 24870 (docs/domeniu.md §9)', function () {
        $data = createTransaction(expense([
            'occurred_on' => '2027-01-06',
            'amount_minor' => 4999,
            'account_id' => $this->revolut->id,
            'category_id' => $this->travel->id,
            'merchant' => 'Booking',
        ]));

        expect($data['amount'])->toBe(['amount_minor' => 4999, 'currency' => 'EUR', 'formatted' => "49,99\u{00A0}€"])
            ->and($data['amount_base'])->toBe(['amount_minor' => 24870, 'currency' => 'RON', 'formatted' => "248,70\u{00A0}lei"])
            // 6 January (Bobotează) is a holiday: the most recent rate on or before it is 5 January's.
            ->and($data['fx'])->toBe(['rate' => '4.97500000', 'rate_date' => '2027-01-05', 'source' => 'bnr', 'status' => 'ok', 'estimated' => false])
            ->and(Transaction::query()->forUser($this->user)->sole()->amount_base_minor)->toBe(24870);
    });

    it('creates an income', function () {
        $data = createTransaction(['kind' => 'income', 'occurred_on' => '2027-01-08', 'amount_minor' => 650000,
            'account_id' => $this->card->id, 'category_id' => $this->salary->id, 'description' => 'Salariu']);

        expect($data['kind'])->toBe('income')->and($data['amount']['formatted'])->toBe("6.500,00\u{00A0}lei");
    });

    it('plans a future transaction with the latest rate, estimated (§2)', function () {
        $data = createTransaction(expense([
            'occurred_on' => '2027-01-20',
            'amount_minor' => 10000,
            'account_id' => $this->revolut->id,
        ]));

        expect($data['status'])->toBe('planned')
            ->and($data['fx'])->toBe(['rate' => '4.98010000', 'rate_date' => '2027-01-14', 'source' => 'bnr', 'status' => 'ok', 'estimated' => true])
            ->and($data['amount_base']['amount_minor'])->toBe(49801);
    });

    it('decides planned or confirmed with "today" in the user\'s time zone', function () {
        // 23:30 in Bucharest on the 14th is already the 15th in Tokyo.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-14 23:30', FxService::TIMEZONE));
        $this->user->forceFill(['timezone' => 'Asia/Tokyo'])->save();

        expect(createTransaction(expense(['occurred_on' => '2027-01-15']))['status'])->toBe('confirmed')
            ->and(createTransaction(expense(['occurred_on' => '2027-01-16']))['status'])->toBe('planned');
    });

    it('saves as pending without a rate when BNR is down and no rate is known (§2)', function () {
        bnr()->unavailable();

        $data = createTransaction(expense(['occurred_on' => '2027-01-06', 'amount_minor' => 4999, 'account_id' => $this->revolut->id]));

        expect($data['fx'])->toBe(['rate' => null, 'rate_date' => null, 'source' => 'bnr', 'status' => 'pending', 'estimated' => false])
            ->and($data['amount_base'])->toBeNull()
            ->and($data['status'])->toBe('confirmed');
    });

    it('saves as pending with the last known rate when BNR is down (§2)', function () {
        bnr()->unavailable();
        FxRate::query()->create(['currency' => 'EUR', 'rate_date' => '2026-12-31', 'rate' => '4.9712', 'source' => 'bnr']);

        $data = createTransaction(expense(['occurred_on' => '2027-01-06', 'amount_minor' => 4999, 'account_id' => $this->revolut->id]));

        // 49,99 × 4,9712 = 248,51
        expect($data['fx'])->toBe(['rate' => '4.97120000', 'rate_date' => '2026-12-31', 'source' => 'bnr', 'status' => 'pending', 'estimated' => false])
            ->and($data['amount_base']['amount_minor'])->toBe(24851);
    });

    it('uses a manual rate, typed with a comma, never asking BNR (§2)', function () {
        $data = createTransaction(expense([
            'occurred_on' => '2027-01-06', 'amount_minor' => 4999, 'account_id' => $this->revolut->id, 'fx_rate' => '4,98',
        ]));

        // 49,99 × 4,98 = 248,9502 → 248,95
        expect($data['fx'])->toBe(['rate' => '4.98000000', 'rate_date' => '2027-01-06', 'source' => 'manual', 'status' => 'ok', 'estimated' => false])
            ->and($data['amount_base']['amount_minor'])->toBe(24895)
            ->and(bnr()->calls)->toBe([]);
    });
});

describe('transfers', function () {
    it('moves lei between two RON accounts: the received amount is the amount sent', function () {
        $data = createTransaction(transfer());

        expect($data['kind'])->toBe('transfer')
            ->and($data['category'])->toBeNull()
            ->and($data['counter_account'])->toBe(['id' => $this->savings->id, 'name' => 'Economii', 'currency' => 'RON', 'archived' => false])
            ->and($data['counter_amount'])->toBe(['amount_minor' => 50000, 'currency' => 'RON', 'formatted' => "500,00\u{00A0}lei"])
            ->and($data['amount_base']['amount_minor'])->toBe(50000);
    });

    it('computes the received amount with the BNR rate when it is not given (mockup T4: 500,00 lei → 100,50 €)', function () {
        $data = createTransaction(transfer(['occurred_on' => '2027-01-06', 'counter_account_id' => $this->revolut->id]));

        expect($data['counter_amount'])->toBe(['amount_minor' => 10050, 'currency' => 'EUR', 'formatted' => "100,50\u{00A0}€"])
            ->and(Transaction::query()->forUser($this->user)->sole()->counter_amount_minor)->toBe(10050);
    });

    it('keeps the received amount typed by the user', function () {
        $data = createTransaction(transfer([
            'occurred_on' => '2027-01-06', 'counter_account_id' => $this->revolut->id, 'counter_amount_minor' => 10000,
        ]));

        expect($data['counter_amount']['amount_minor'])->toBe(10000)
            ->and($data['amount_base']['amount_minor'])->toBe(50000);
    });

    it('converts between two foreign currencies through RON', function () {
        $usd = Account::factory()->for($this->user)->create(['name' => 'Revolut USD', 'currency' => 'USD']);

        $data = createTransaction(transfer([
            'occurred_on' => '2027-01-12', 'amount_minor' => 10000, 'account_id' => $this->revolut->id, 'counter_account_id' => $usd->id,
        ]));

        // 100,00 € × 4,9780 / 4,3651 = 114,04 $; in lei: 100,00 € × 4,9780 = 497,80
        expect($data['counter_amount']['amount_minor'])->toBe(11404)
            ->and($data['counter_amount']['currency'])->toBe('USD')
            ->and($data['amount_base']['amount_minor'])->toBe(49780);
    });

    it('asks for the received amount when BNR has no rate for it', function () {
        bnr()->unavailable();

        actingAs($this->user)
            ->postJson('/api/v1/transactions', transfer(['counter_account_id' => $this->revolut->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.counter_amount_minor.0', 'Nu avem cursul BNR pentru această dată. Introdu suma primită.');

        expect(Transaction::query()->forUser($this->user)->count())->toBe(0);
    });

    it('asks for the received amount when BNR is down, even with an older rate known', function () {
        bnr()->unavailable();
        FxRate::query()->create(['currency' => 'EUR', 'rate_date' => '2026-12-31', 'rate' => '4.9712', 'source' => 'bnr']);

        actingAs($this->user)
            ->postJson('/api/v1/transactions', transfer(['counter_account_id' => $this->revolut->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.counter_amount_minor.0', 'Nu avem cursul BNR pentru această dată. Introdu suma primită.');

        // With the received amount typed, the transfer is saved (RON side: no rate needed).
        $data = createTransaction(transfer(['counter_account_id' => $this->revolut->id, 'counter_amount_minor' => 10000]));
        expect($data['counter_amount']['amount_minor'])->toBe(10000);
    });

    it('refuses a received amount different from the amount for the same currency', function () {
        actingAs($this->user)
            ->postJson('/api/v1/transactions', transfer(['counter_amount_minor' => 49000]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.counter_amount_minor.0', 'Conturile au aceeași monedă, deci suma primită e egală cu suma trimisă.');
    });
});

describe('validation', function () {
    it('checks the fields, with Romanian messages', function (Closure $payload, string $field, string $message) {
        actingAs($this->user)
            ->postJson('/api/v1/transactions', $payload())
            ->assertUnprocessable()
            ->assertJsonPath("errors.{$field}.0", $message);

        expect(Transaction::query()->forUser($this->user)->count())->toBe(0);
    })->with([
        'expense with an income category' => [fn () => expense(['category_id' => test()->salary->id]), 'category_id', 'Categoria nu se potrivește cu tipul tranzacției.'],
        'income with an expense category' => [fn () => expense(['kind' => 'income']), 'category_id', 'Categoria nu se potrivește cu tipul tranzacției.'],
        'expense without a category' => [fn () => expense(['category_id' => null]), 'category_id', 'Alege o categorie.'],
        'transfer with a category' => [fn () => transfer(['category_id' => test()->food->id]), 'category_id', 'Transferul nu are categorie.'],
        'transfer to the same account' => [fn () => transfer(['counter_account_id' => test()->card->id]), 'counter_account_id', 'Transferul cere două conturi diferite.'],
        'transfer without a destination' => [fn () => transfer(['counter_account_id' => null]), 'counter_account_id', 'Alege contul în care transferi.'],
        'expense with a destination' => [fn () => expense(['counter_account_id' => test()->savings->id]), 'counter_account_id', 'Doar transferul are cont destinație.'],
        'expense with a received amount' => [fn () => expense(['counter_amount_minor' => 100]), 'counter_amount_minor', 'Doar transferul are sumă primită.'],
        'unknown kind' => [fn () => expense(['kind' => 'refund']), 'kind', 'Valoarea aleasă pentru tip nu este validă.'],
        'zero amount' => [fn () => expense(['amount_minor' => 0]), 'amount_minor', 'Câmpul sumă trebuie să fie cel puțin 1.'],
        'negative amount' => [fn () => expense(['amount_minor' => -500]), 'amount_minor', 'Câmpul sumă trebuie să fie cel puțin 1.'],
        'amount with decimals' => [fn () => expense(['amount_minor' => 230.45]), 'amount_minor', 'Câmpul sumă trebuie să fie un număr întreg.'],
        'amount too large' => [fn () => expense(['amount_minor' => 1_000_000_000_000_000]), 'amount_minor', 'Câmpul sumă nu poate fi mai mare de 999999999999999.'],
        'date with a time' => [fn () => expense(['occurred_on' => '2027-01-09 10:00']), 'occurred_on', 'Câmpul dată nu respectă formatul Y-m-d.'],
        'date before BNR files' => [fn () => expense(['occurred_on' => '2004-12-31']), 'occurred_on', 'Câmpul dată trebuie să fie o dată egală cu sau după 2005-01-01.'],
        'account missing' => [fn () => expense(['account_id' => null]), 'account_id', 'Câmpul cont este obligatoriu.'],
        'unknown account' => [fn () => expense(['account_id' => '01hzzzzzzzzzzzzzzzzzzzzzzz']), 'account_id', 'Contul ales nu există sau e arhivat.'],
        'manual rate on a RON account' => [fn () => expense(['fx_rate' => '4.975']), 'fx_rate', 'Cursul se poate introduce doar pentru conturile în valută.'],
        'manual rate with 9 decimals' => [fn () => expense(['account_id' => test()->revolut->id, 'fx_rate' => '4.123456789']), 'fx_rate', 'Cursul trebuie să fie un număr pozitiv, cu cel mult 8 zecimale.'],
        'manual rate zero' => [fn () => expense(['account_id' => test()->revolut->id, 'fx_rate' => '0,00']), 'fx_rate', 'Cursul trebuie să fie un număr pozitiv, cu cel mult 8 zecimale.'],
        'manual rate negative' => [fn () => expense(['account_id' => test()->revolut->id, 'fx_rate' => '-4.97']), 'fx_rate', 'Cursul trebuie să fie un număr pozitiv, cu cel mult 8 zecimale.'],
        'manual rate with 6 integer digits' => [fn () => expense(['account_id' => test()->revolut->id, 'fx_rate' => '100000']), 'fx_rate', 'Cursul trebuie să fie un număr pozitiv, cu cel mult 8 zecimale.'],
        'account id that is not a ULID' => [fn () => expense(['account_id' => 'card-salariu']), 'account_id', 'Câmpul cont nu este un identificator valid.'],
        'control character in the merchant' => [fn () => expense(['merchant' => "Kauf\u{0000}land"]), 'merchant', 'Câmpul comerciant conține caractere nepermise.'],
        'merchant too long' => [fn () => expense(['merchant' => str_repeat('a', 256)]), 'merchant', 'Câmpul comerciant nu poate avea mai mult de 255 caractere.'],
    ]);

    it('refuses text that is not valid UTF-8, before it reaches the database', function () {
        actingAs($this->user)
            ->post('/api/v1/transactions', expense(['description' => "Caf\xC3\x28"]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.description.0', 'Câmpul descriere conține caractere nepermise.');

        actingAs($this->user)->getJson('/api/v1/transactions?q=%C3%28')->assertUnprocessable()->assertJsonValidationErrors('q');
    });

    it('answers 422 when the RON equivalent does not fit, never 500', function () {
        actingAs($this->user)
            ->postJson('/api/v1/transactions', expense([
                'account_id' => $this->revolut->id, 'amount_minor' => 999_999_999_999_999, 'fx_rate' => '99999.99999999',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.amount_minor.0', 'Suma e prea mare pentru conversia în lei.');

        expect(Transaction::query()->forUser($this->user)->count())->toBe(0);
    });

    it('refuses an archived account or category for a new transaction', function () {
        $this->card->forceFill(['archived_at' => now()])->save();
        $this->travel->forceFill(['archived_at' => now()])->save();

        actingAs($this->user)
            ->postJson('/api/v1/transactions', expense(['category_id' => $this->travel->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.account_id.0', 'Contul ales nu există sau e arhivat.')
            ->assertJsonPath('errors.category_id.0', 'Categoria aleasă nu există sau e arhivată.');
    });

    it('refuses an archived destination account', function () {
        $this->savings->forceFill(['archived_at' => now()])->save();

        actingAs($this->user)
            ->postJson('/api/v1/transactions', transfer())
            ->assertUnprocessable()
            ->assertJsonPath('errors.counter_account_id.0', 'Contul ales nu există sau e arhivat.');
    });
});

describe('show, update and delete', function () {
    it('shows a transaction', function () {
        $id = createTransaction(expense())['id'];

        actingAs($this->user)
            ->getJson("/api/v1/transactions/{$id}")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.merchant', 'Kaufland');
    });

    it('recomputes the RON equivalent and the rate when the amount or the date changes', function () {
        $id = createTransaction(expense(['occurred_on' => '2027-01-06', 'amount_minor' => 4999, 'account_id' => $this->revolut->id]))['id'];

        actingAs($this->user)
            ->patchJson("/api/v1/transactions/{$id}", ['occurred_on' => '2027-01-12', 'amount_minor' => 10000])
            ->assertOk()
            ->assertJsonPath('data.fx.rate', '4.97800000')
            ->assertJsonPath('data.fx.rate_date', '2027-01-12')
            ->assertJsonPath('data.amount_base.amount_minor', 49780)
            ->assertJsonPath('data.merchant', 'Kaufland');
    });

    it('follows the date: moved to the future it is planned and estimated, moved back it is confirmed', function () {
        $id = createTransaction(expense(['account_id' => $this->revolut->id]))['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['occurred_on' => '2027-02-01'])
            ->assertOk()->assertJsonPath('data.status', 'planned')->assertJsonPath('data.fx.estimated', true);

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['occurred_on' => '2027-01-13'])
            ->assertOk()->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.fx.estimated', false);
    });

    it('keeps a manual rate until it is replaced, and goes back to BNR with fx_rate null', function () {
        $id = createTransaction(expense(['occurred_on' => '2027-01-06', 'amount_minor' => 4999, 'account_id' => $this->revolut->id, 'fx_rate' => '5']))['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['amount_minor' => 10000])
            ->assertOk()
            ->assertJsonPath('data.fx.source', 'manual')
            ->assertJsonPath('data.fx.rate', '5.00000000')
            ->assertJsonPath('data.amount_base.amount_minor', 50000);

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['fx_rate' => null])
            ->assertOk()
            ->assertJsonPath('data.fx.source', 'bnr')
            ->assertJsonPath('data.fx.rate', '4.97500000')
            ->assertJsonPath('data.amount_base.amount_minor', 49750);
    });

    it('drops the manual rate when the transaction moves to a RON account', function () {
        $id = createTransaction(expense(['account_id' => $this->revolut->id, 'fx_rate' => '5']))['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['account_id' => $this->card->id])
            ->assertOk()
            ->assertJsonPath('data.amount.currency', 'RON')
            ->assertJsonPath('data.fx.source', 'bnr')
            ->assertJsonPath('data.fx.rate', '1.00000000')
            ->assertJsonPath('data.amount_base.amount_minor', 23045);
    });

    it('keeps a typed received amount when only the texts change, and recomputes it when the amount changes', function () {
        $id = createTransaction(transfer(['occurred_on' => '2027-01-06', 'counter_account_id' => $this->revolut->id, 'counter_amount_minor' => 10000]))['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['notes' => 'economii'])
            ->assertOk()->assertJsonPath('data.counter_amount.amount_minor', 10000);

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['amount_minor' => 100000])
            ->assertOk()->assertJsonPath('data.counter_amount.amount_minor', 20101); // 1.000,00 / 4,9750 = 201,005 → 201,01
    });

    it('validates the whole transaction after a partial edit', function () {
        $id = createTransaction(transfer())['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['counter_account_id' => $this->card->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.counter_account_id.0', 'Transferul cere două conturi diferite.');

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['category_id' => $this->food->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.category_id.0', 'Transferul nu are categorie.');
    });

    it('never changes the kind', function () {
        $id = createTransaction(expense())['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['kind' => 'income', 'category_id' => $this->salary->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.kind.0', 'Tipul tranzacției nu se poate schimba.');
    });

    it('keeps an account or category archived after the fact, but refuses switching to an archived one', function () {
        $id = createTransaction(expense())['id'];
        $this->card->forceFill(['archived_at' => now()])->save();
        $this->food->forceFill(['archived_at' => now()])->save();

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['amount_minor' => 20000])
            ->assertOk()
            ->assertJsonPath('data.account.archived', true)
            ->assertJsonPath('data.category.archived', true);

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['category_id' => $this->travel->id])->assertOk();
        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['category_id' => $this->food->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.category_id.0', 'Categoria aleasă nu există sau e arhivată.');
    });

    it('deletes a transaction, after which its account can be deleted', function () {
        $id = createTransaction(expense())['id'];

        actingAs($this->user)->deleteJson("/api/v1/transactions/{$id}")->assertNoContent();

        expect(Transaction::query()->forUser($this->user)->count())->toBe(0);
        actingAs($this->user)->getJson("/api/v1/accounts/{$this->card->id}")
            ->assertJsonPath('data.deletable', true)
            ->assertJsonPath('data.currency_locked', false);
    });
});

describe('list', function () {
    beforeEach(function () {
        $this->rows = [
            'salary' => createTransaction(['kind' => 'income', 'occurred_on' => '2027-01-08', 'amount_minor' => 650000,
                'account_id' => $this->card->id, 'category_id' => $this->salary->id, 'description' => 'Salariu']),
            'kaufland' => createTransaction(expense()),
            'booking' => createTransaction(expense(['occurred_on' => '2027-01-06', 'amount_minor' => 4999,
                'account_id' => $this->revolut->id, 'category_id' => $this->travel->id, 'merchant' => 'Booking', 'notes' => 'Hotel 100% rambursabil'])),
            'savings' => createTransaction(transfer()),
            'altex' => createTransaction(expense(['occurred_on' => '2027-01-15', 'amount_minor' => 20000, 'merchant' => 'Altex', 'description' => 'Rată laptop'])),
        ];
    });

    it('lists newest first, paginated, with no-store', function () {
        $response = actingAs($this->user)->getJson('/api/v1/transactions?per_page=2')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 3);

        expect(array_column($response->json('data'), 'id'))->toBe([$this->rows['altex']['id'], $this->rows['kaufland']['id']])
            ->and(listIds('?per_page=2&page=3'))->toBe([$this->rows['booking']['id']]);
    });

    it('filters by period, account (source or destination), category, kind and status', function () {
        $r = fn (string ...$keys) => array_map(fn ($key) => $this->rows[$key]['id'], $keys);

        expect(listIds('?from=2027-01-08&to=2027-01-09'))->toBe($r('kaufland', 'savings', 'salary'))
            ->and(listIds("?account_id={$this->savings->id}"))->toBe($r('savings'))
            ->and(listIds("?account_id={$this->card->id}&kind=transfer"))->toBe($r('savings'))
            ->and(listIds("?category_id={$this->travel->id}"))->toBe($r('booking'))
            ->and(listIds('?kind=income'))->toBe($r('salary'))
            ->and(listIds('?status=planned'))->toBe($r('altex'));
    });

    it('searches merchant, description and notes case-insensitively, and amounts', function () {
        $r = fn (string ...$keys) => array_map(fn ($key) => $this->rows[$key]['id'], $keys);

        expect(listIds('?q=kauf'))->toBe($r('kaufland'))
            ->and(listIds('?q='.urlencode('RATĂ')))->toBe($r('altex'))
            ->and(listIds('?q=hotel'))->toBe($r('booking'))
            ->and(listIds('?q='.urlencode('100%')))->toBe($r('booking'))
            ->and(listIds('?q='.urlencode('%')))->toBe($r('booking'))
            ->and(listIds('?q='.urlencode('_')))->toBe([])
            ->and(listIds('?q='.urlencode('49,99')))->toBe($r('booking'))
            ->and(listIds('?q=500'))->toBe($r('savings'))
            ->and(listIds('?q=nimic'))->toBe([]);
    });

    it('summarises the whole filtered set: confirmed and planned counts, confirmed expenses in lei', function () {
        actingAs($this->user)->getJson('/api/v1/transactions?per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.summary', [
                'confirmed_count' => 4,
                'planned_count' => 1,
                // Kaufland 230,45 + Booking 49,99 € (248,70 lei) = 479,15 lei; the planned Altex and the transfer are not spent.
                'spent' => ['amount_minor' => 47915, 'currency' => 'RON', 'formatted' => "479,15\u{00A0}lei"],
            ]);

        actingAs($this->user)->getJson('/api/v1/transactions?kind=income')
            ->assertJsonPath('meta.summary.confirmed_count', 1)
            ->assertJsonPath('meta.summary.planned_count', 0)
            ->assertJsonPath('meta.summary.spent.amount_minor', 0);
    });

    it('totals each day on the page in lei: confirmed income minus expenses, transfers left out', function () {
        actingAs($this->user)->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonPath('meta.day_totals', [
                ['date' => '2027-01-09', 'total' => ['amount_minor' => -23045, 'currency' => 'RON', 'formatted' => "-230,45\u{00A0}lei"]],
                ['date' => '2027-01-08', 'total' => ['amount_minor' => 650000, 'currency' => 'RON', 'formatted' => "6.500,00\u{00A0}lei"]],
                ['date' => '2027-01-06', 'total' => ['amount_minor' => -24870, 'currency' => 'RON', 'formatted' => "-248,70\u{00A0}lei"]],
            ]);
    });

    it('totals the whole day even when the page shows only part of it', function () {
        createTransaction(expense(['amount_minor' => 1000, 'merchant' => 'Covrigi']));

        // Page 1: Altex (15th, planned) and Covrigi (9th); Kaufland (9th) is on page 2.
        actingAs($this->user)->getJson('/api/v1/transactions?per_page=2')
            ->assertJsonPath('meta.day_totals', [
                ['date' => '2027-01-09', 'total' => ['amount_minor' => -24045, 'currency' => 'RON', 'formatted' => "-240,45\u{00A0}lei"]],
            ]);
    });

    it('validates the filters', function (string $query, string $field) {
        actingAs($this->user)->getJson('/api/v1/transactions'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
    })->with([
        ['?from=09.01.2027', 'from'],
        ['?from=2027-01-10&to=2027-01-09', 'to'],
        ['?kind=refund', 'kind'],
        ['?status=done', 'status'],
        ['?account_id=abc', 'account_id'],
        ['?per_page=101', 'per_page'],
    ]);

    it('retries pending conversions when they are read (§2)', function () {
        bnr()->unavailable();
        Cache::flush();
        FxRate::query()->delete();
        $pending = createTransaction(expense(['occurred_on' => '2027-01-12', 'amount_minor' => 10000, 'account_id' => $this->revolut->id]));
        expect($pending['fx']['status'])->toBe('pending')->and($pending['amount_base'])->toBeNull();

        bnrBackOnline();

        $row = collect(actingAs($this->user)->getJson('/api/v1/transactions')->assertOk()->json('data'))->firstWhere('id', $pending['id']);
        expect($row['fx'])->toBe(['rate' => '4.97800000', 'rate_date' => '2027-01-12', 'source' => 'bnr', 'status' => 'ok', 'estimated' => false])
            ->and($row['amount_base']['amount_minor'])->toBe(49780)
            ->and(Transaction::query()->forUser($this->user)->findOrFail($pending['id'])->fx_status)->toBe('ok');
    });

    it('retries a pending conversion on the detail too', function () {
        bnr()->unavailable();
        Cache::flush();
        FxRate::query()->delete();
        $id = createTransaction(expense(['occurred_on' => '2027-01-12', 'amount_minor' => 10000, 'account_id' => $this->revolut->id]))['id'];

        bnrBackOnline();

        actingAs($this->user)->getJson("/api/v1/transactions/{$id}")
            ->assertOk()
            ->assertJsonPath('data.fx.status', 'ok')
            ->assertJsonPath('data.amount_base.amount_minor', 49780);
    });
});

describe('isolation', function () {
    it('answers 404 to another user on show, update and delete, and leaves the transaction unchanged', function () {
        $transaction = Transaction::query()->forUser($this->user)->findOrFail(createTransaction(expense())['id']);

        $this->assertIsolated($transaction, 'GET', "/api/v1/transactions/{$transaction->id}");
        $this->assertIsolated($transaction, 'PATCH', "/api/v1/transactions/{$transaction->id}", ['amount_minor' => 1]);
        $this->assertIsolated($transaction, 'DELETE', "/api/v1/transactions/{$transaction->id}");
    });

    it('never lists another user\'s transactions, even when filtering by their account', function () {
        $intruder = User::factory()->create();
        // The intruder's own expense, on the same day as A's: their totals must hold only it.
        Transaction::factory()->create(['user_id' => $intruder->id, 'occurred_on' => '2027-01-09', 'amount_minor' => 1000]);
        createTransaction(expense());

        actingAs($intruder)->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.summary.confirmed_count', 1)
            ->assertJsonPath('meta.summary.spent.amount_minor', 1000)
            ->assertJsonPath('meta.day_totals.0.total.amount_minor', -1000);
        actingAs($intruder)->getJson("/api/v1/transactions?account_id={$this->card->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.summary.confirmed_count', 0)
            ->assertJsonPath('meta.day_totals', []);
    });

    it('refuses another user\'s accounts and categories, exactly like missing ones', function (string $field) {
        $intruder = User::factory()->create();
        $theirs = [
            'account_id' => Account::factory()->for($intruder)->create()->id,
            'counter_account_id' => Account::factory()->for($intruder)->create()->id,
            'category_id' => Category::factory()->for($intruder)->create()->id,
        ];
        $payload = $field === 'counter_account_id' ? transfer([$field => $theirs[$field]]) : expense([$field => $theirs[$field]]);
        $message = $field === 'category_id' ? 'Categoria aleasă nu există sau e arhivată.' : 'Contul ales nu există sau e arhivat.';

        actingAs($this->user)->postJson('/api/v1/transactions', $payload)
            ->assertUnprocessable()
            ->assertJsonPath("errors.{$field}.0", $message);

        expect(Transaction::query()->withoutGlobalScopes()->count())->toBe(0);
    })->with(['account_id', 'counter_account_id', 'category_id']);

    it('refuses another user\'s account or category on edit', function () {
        $intruder = User::factory()->create();
        $account = Account::factory()->for($intruder)->create();
        $category = Category::factory()->for($intruder)->create();
        $id = createTransaction(expense())['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['account_id' => $account->id, 'category_id' => $category->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.account_id.0', 'Contul ales nu există sau e arhivat.')
            ->assertJsonPath('errors.category_id.0', 'Categoria aleasă nu există sau e arhivată.');

        expect(Transaction::query()->forUser($this->user)->findOrFail($id)->account_id)->toBe($this->card->id);
    });

    it('refuses another user\'s destination account on edit', function () {
        $theirs = Account::factory()->for(User::factory()->create())->create();
        $id = createTransaction(transfer())['id'];

        actingAs($this->user)->patchJson("/api/v1/transactions/{$id}", ['counter_account_id' => $theirs->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.counter_account_id.0', 'Contul ales nu există sau e arhivat.');

        expect(Transaction::query()->forUser($this->user)->findOrFail($id)->counter_account_id)->toBe($this->savings->id);
    });

    it('finds nothing when filtering by another user\'s category', function () {
        createTransaction(expense());

        actingAs(User::factory()->create())->getJson("/api/v1/transactions?category_id={$this->food->id}")
            ->assertOk()->assertJsonPath('meta.total', 0);
    });

    it('ignores a user_id in the payload', function () {
        $intruder = User::factory()->create();

        createTransaction(expense(['user_id' => $intruder->id]));

        expect(Transaction::query()->forUser($this->user)->count())->toBe(1)
            ->and(Transaction::query()->forUser($intruder)->count())->toBe(0);
    });
});

describe('access', function () {
    it('answers 401 without a session and 403 to an unverified user', function (string $method, string $uri) {
        $this->json($method, $uri)->assertUnauthorized();
        actingAs(User::factory()->unverified()->create())->json($method, $uri)->assertForbidden();
    })->with([
        ['GET', '/api/v1/transactions'],
        ['POST', '/api/v1/transactions'],
        ['GET', '/api/v1/transactions/01hzzzzzzzzzzzzzzzzzzzzzzz'],
        ['PATCH', '/api/v1/transactions/01hzzzzzzzzzzzzzzzzzzzzzzz'],
        ['DELETE', '/api/v1/transactions/01hzzzzzzzzzzzzzzzzzzzzzzz'],
    ]);
});
