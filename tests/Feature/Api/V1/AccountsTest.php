<?php

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create(['timezone' => 'Europe/Bucharest']);
});

function accountPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Revolut EUR',
        'type' => 'current',
        'currency' => 'EUR',
        'opening_balance_minor' => 21240,
    ], $overrides);
}

describe('create', function () {
    it('creates an account whose "Sold actual" is the opening balance, dated today in the user\'s time zone', function () {
        // 21:30 UTC on the 13th is already the 14th in Tokyo (and still the 13th in Bucharest).
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-13 21:30', 'UTC'));
        $this->user->forceFill(['timezone' => 'Asia/Tokyo'])->save();

        actingAs($this->user)
            ->postJson('/api/v1/accounts', accountPayload())
            ->assertCreated()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.name', 'Revolut EUR')
            ->assertJsonPath('data.type', 'current')
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonPath('data.opening_balance', ['amount_minor' => 21240, 'currency' => 'EUR', 'formatted' => "212,40\u{00A0}€"])
            ->assertJsonPath('data.opening_date', '2027-01-14')
            ->assertJsonPath('data.archived_at', null)
            ->assertJsonPath('data.currency_locked', false)
            ->assertJsonPath('data.deletable', true);

        CarbonImmutable::setTestNow();
    });

    it('accepts a zero balance', function () {
        actingAs($this->user)
            ->postJson('/api/v1/accounts', accountPayload(['opening_balance_minor' => 0, 'currency' => 'RON']))
            ->assertCreated()
            ->assertJsonPath('data.opening_balance.formatted', "0,00\u{00A0}lei");
    });

    it('validates the fields, with Romanian messages', function (array $override, string $field, string $message) {
        actingAs($this->user)
            ->postJson('/api/v1/accounts', accountPayload($override))
            ->assertUnprocessable()
            ->assertJsonPath("errors.{$field}.0", $message);
    })->with([
        'name missing' => [['name' => ''], 'name', 'Câmpul nume este obligatoriu.'],
        'unknown type' => [['type' => 'crypto'], 'type', 'Valoarea aleasă pentru tip nu este validă.'],
        'no BNR rate' => [['currency' => 'ARS'], 'currency', 'Valoarea aleasă pentru monedă nu este validă.'],
        'BGN (euro since 2026)' => [['currency' => 'BGN'], 'currency', 'Valoarea aleasă pentru monedă nu este validă.'],
        'negative balance' => [['opening_balance_minor' => -100], 'opening_balance_minor', 'Câmpul sold actual trebuie să fie cel puțin 0.'],
        'fractional minor units' => [['opening_balance_minor' => 12.5], 'opening_balance_minor', 'Câmpul sold actual trebuie să fie un număr întreg.'],
        'balance as text' => [['opening_balance_minor' => '212,40'], 'opening_balance_minor', 'Câmpul sold actual trebuie să fie un număr întreg.'],
    ]);

    it('normalizes the currency code', function () {
        actingAs($this->user)
            ->postJson('/api/v1/accounts', accountPayload(['currency' => ' eur ']))
            ->assertCreated()
            ->assertJsonPath('data.currency', 'EUR');
    });
});

describe('list and archive', function () {
    beforeEach(function () {
        $this->active = Account::factory()->for($this->user)->create(['name' => 'Card salariu']);
        $this->archived = Account::factory()->for($this->user)->archived()->create(['name' => 'Cont vechi']);
    });

    it('lists only active accounts for selectors', function () {
        actingAs($this->user)
            ->getJson('/api/v1/accounts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->active->id);
    });

    it('lists archived accounts too when asked (S3, history), after the active ones', function () {
        actingAs($this->user)
            ->getJson('/api/v1/accounts?with_archived=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $this->active->id)
            ->assertJsonPath('data.1.id', $this->archived->id)
            ->assertJsonPath('data.1.archived_at', fn (?string $at) => $at !== null);
    });

    it('still shows an archived account by id (history)', function () {
        actingAs($this->user)
            ->getJson("/api/v1/accounts/{$this->archived->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Cont vechi');
    });

    it('archives and restores', function () {
        actingAs($this->user)->postJson("/api/v1/accounts/{$this->active->id}/archive")->assertOk()
            ->assertJsonPath('data.archived_at', fn (?string $at) => $at !== null);
        actingAs($this->user)->getJson('/api/v1/accounts')->assertJsonCount(0, 'data');

        actingAs($this->user)->postJson("/api/v1/accounts/{$this->active->id}/restore")->assertOk()
            ->assertJsonPath('data.archived_at', null);
        actingAs($this->user)->getJson('/api/v1/accounts')->assertJsonCount(1, 'data');
    });
});

describe('update and the currency rule', function () {
    beforeEach(function () {
        $this->account = Account::factory()->for($this->user)->create(['currency' => 'RON', 'opening_balance_minor' => 50000]);
    });

    it('renames and changes the type', function () {
        actingAs($this->user)
            ->patchJson("/api/v1/accounts/{$this->account->id}", ['name' => 'Economii', 'type' => 'savings'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Economii')
            ->assertJsonPath('data.type', 'savings');
    });

    it('changes the currency while the account has no transactions', function () {
        actingAs($this->user)
            ->patchJson("/api/v1/accounts/{$this->account->id}", ['currency' => 'EUR'])
            ->assertOk()
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonPath('data.opening_balance.currency', 'EUR')
            ->assertJsonPath('data.opening_balance.amount_minor', 50000);
    });

    it('refuses to change the currency once the account has transactions, with a clear error', function (string $column) {
        $other = Account::factory()->for($this->user)->create();
        $column === 'account_id'
            ? Transaction::factory()->create(['user_id' => $this->user->id, 'account_id' => $this->account->id])
            : Transaction::factory()->transfer()->create([
                'user_id' => $this->user->id,
                'account_id' => $other->id,
                'counter_account_id' => $this->account->id,
            ]);

        actingAs($this->user)
            ->patchJson("/api/v1/accounts/{$this->account->id}", ['currency' => 'EUR'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.currency.0', 'Moneda nu se mai poate schimba: contul are tranzacții.');

        expect($this->account->fresh()->currency)->toBe('RON');
        actingAs($this->user)->getJson("/api/v1/accounts/{$this->account->id}")->assertJsonPath('data.currency_locked', true);
    })->with(['account_id', 'counter_account_id']);

    it('keeps the opening balance read-only on edit', function () {
        actingAs($this->user)
            ->patchJson("/api/v1/accounts/{$this->account->id}", ['opening_balance_minor' => 1])
            ->assertOk();

        expect($this->account->fresh()->opening_balance_minor)->toBe(50000);
    });
});

describe('delete', function () {
    it('deletes an unused account', function () {
        $account = Account::factory()->for($this->user)->create();

        actingAs($this->user)->deleteJson("/api/v1/accounts/{$account->id}")->assertNoContent();

        expect(Account::query()->forUser($this->user)->count())->toBe(0);
    });

    it('refuses to delete an account with transactions: archive it instead', function () {
        $account = Account::factory()->for($this->user)->create();
        Transaction::factory()->create(['user_id' => $this->user->id, 'account_id' => $account->id]);

        actingAs($this->user)
            ->deleteJson("/api/v1/accounts/{$account->id}")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Contul e folosit, deci nu poate fi șters. Îl poți arhiva.', 'errors' => []]);

        expect(Account::query()->forUser($this->user)->count())->toBe(1);
    });
});

describe('access', function () {
    it('answers 401 without a session and 403 to an unverified user', function () {
        $this->getJson('/api/v1/accounts')->assertUnauthorized();

        actingAs(User::factory()->unverified()->create())->getJson('/api/v1/accounts')->assertForbidden();
    });
});

describe('isolation', function () {
    beforeEach(function () {
        $this->theirs = Account::factory()->for($this->user)->create(['name' => 'Contul lui A']);
    });

    it('hides another user\'s account on every endpoint with an id', function (string $method, string $suffix, array $payload) {
        $this->assertIsolated($this->theirs, $method, "/api/v1/accounts/{$this->theirs->id}{$suffix}", $payload);
    })->with([
        'show' => ['GET', '', []],
        'update' => ['PATCH', '', ['name' => 'x']],
        'delete' => ['DELETE', '', []],
        'archive' => ['POST', '/archive', []],
        'restore' => ['POST', '/restore', []],
    ]);

    it('does not list another user\'s accounts', function () {
        actingAs(User::factory()->create())
            ->getJson('/api/v1/accounts?with_archived=1')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonMissing(['id' => $this->theirs->id]);
    });

    it('creates accounts only for the authenticated user, whatever the payload says', function () {
        $intruder = User::factory()->create();

        actingAs($intruder)
            ->postJson('/api/v1/accounts', accountPayload(['user_id' => $this->user->id]))
            ->assertCreated();

        expect(Account::query()->forUser($this->user)->count())->toBe(1)
            ->and(Account::query()->forUser($intruder)->count())->toBe(1);
    });
});
