<?php

use App\Models\Category;
use App\Models\User;
use App\Support\CategoryAppearance;
use App\Support\DefaultCategories;
use Illuminate\Support\Str;
use Tests\Fixtures\TransactionsTable;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
});

function categoryPayload(array $overrides = []): array
{
    return array_merge(['name' => 'Sport', 'kind' => 'expense', 'icon' => 'dumbbell', 'color' => '#7E8F3A'], $overrides);
}

describe('default categories', function () {
    it('creates the default categories of docs/domeniu.md §3 at registration', function () {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'o-parola-lunga', 'terms' => true,
        ])->assertCreated();

        $ana = User::query()->where('email', 'ana@example.test')->sole();
        $names = fn (string $kind) => Category::query()->forUser($ana)->where('kind', $kind)->orderBy('name')->pluck('name')->all();

        expect($names('income'))->toEqualCanonicalizing([
            'Salariu', 'Bonusuri', 'Freelance', 'Chirii încasate', 'Dobânzi și dividende', 'Cadouri primite', 'Alte venituri',
        ])->and($names('expense'))->toEqualCanonicalizing([
            'Locuință', 'Utilități', 'Alimente', 'Restaurante și livrări', 'Transport și combustibil', 'Mașină', 'Sănătate',
            'Abonamente', 'Telefon și internet', 'Haine', 'Casă și electronice', 'Educație', 'Divertisment', 'Călătorii',
            'Cadouri', 'Animale', 'Taxe și impozite', 'Alte cheltuieli',
        ]);
    });

    it('creates them only once', function () {
        DefaultCategories::createFor($this->user);
        DefaultCategories::createFor($this->user);

        expect(Category::query()->forUser($this->user)->count())->toBe(25);
    });

    it('gives every default an allowed icon and color', function () {
        foreach ([...DefaultCategories::INCOME, ...DefaultCategories::EXPENSE] as [, $icon, $color]) {
            expect(CategoryAppearance::ICONS)->toContain($icon)
                ->and(CategoryAppearance::COLORS)->toContain($color);
        }
    });
});

describe('create and edit', function () {
    it('creates a category', function () {
        actingAs($this->user)
            ->postJson('/api/v1/categories', categoryPayload())
            ->assertCreated()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.name', 'Sport')
            ->assertJsonPath('data.kind', 'expense')
            ->assertJsonPath('data.icon', 'dumbbell')
            ->assertJsonPath('data.color', '#7E8F3A')
            ->assertJsonPath('data.deletable', true);
    });

    it('validates the fields', function (array $override, string $field, string $message) {
        actingAs($this->user)
            ->postJson('/api/v1/categories', categoryPayload($override))
            ->assertUnprocessable()
            ->assertJsonPath("errors.{$field}.0", $message);
    })->with([
        'name missing' => [['name' => '  '], 'name', 'Câmpul nume este obligatoriu.'],
        'unknown kind' => [['kind' => 'transfer'], 'kind', 'Valoarea aleasă pentru tip nu este validă.'],
        'unknown icon' => [['icon' => 'skull'], 'icon', 'Valoarea aleasă pentru iconiță nu este validă.'],
        'color outside the palette' => [['color' => '#FF0000'], 'color', 'Valoarea aleasă pentru culoare nu este validă.'],
    ]);

    it('refuses a duplicate name of the same kind, case-insensitively', function () {
        Category::factory()->for($this->user)->create(['name' => 'Sport', 'kind' => 'expense']);

        actingAs($this->user)
            ->postJson('/api/v1/categories', categoryPayload(['name' => 'SPORT']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Ai deja o categorie cu acest nume.');

        // The same name is fine for the other kind.
        actingAs($this->user)->postJson('/api/v1/categories', categoryPayload(['kind' => 'income']))->assertCreated();
    });

    it('allows the same name for another user', function () {
        Category::factory()->for(User::factory())->create(['name' => 'Sport', 'kind' => 'expense']);

        actingAs($this->user)->postJson('/api/v1/categories', categoryPayload())->assertCreated();
    });

    it('edits name, icon and color, keeping its own name allowed', function () {
        $category = Category::factory()->for($this->user)->create(['name' => 'Sport']);

        actingAs($this->user)
            ->patchJson("/api/v1/categories/{$category->id}", ['name' => 'Sport', 'icon' => 'dumbbell', 'color' => '#3F8F86'])
            ->assertOk()
            ->assertJsonPath('data.icon', 'dumbbell')
            ->assertJsonPath('data.color', '#3F8F86');
    });

    it('never changes the kind', function () {
        $category = Category::factory()->for($this->user)->create(['kind' => 'expense']);

        actingAs($this->user)
            ->patchJson("/api/v1/categories/{$category->id}", ['kind' => 'income'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.kind.0', 'Tipul categoriei nu se poate schimba.');
    });
});

describe('list, archive and delete', function () {
    beforeEach(function () {
        $this->food = Category::factory()->for($this->user)->create(['name' => 'Alimente', 'kind' => 'expense']);
        $this->salary = Category::factory()->for($this->user)->income()->create(['name' => 'Salariu']);
        $this->gifts = Category::factory()->for($this->user)->archived()->create(['name' => 'Cadouri', 'kind' => 'expense']);
    });

    it('lists only active categories for selectors, filtered by kind', function () {
        actingAs($this->user)
            ->getJson('/api/v1/categories?kind=expense')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Alimente');
    });

    it('lists archived categories too when asked (S4 "Arhivate", history)', function () {
        actingAs($this->user)
            ->getJson('/api/v1/categories?kind=expense&with_archived=1')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Alimente')
            ->assertJsonPath('data.1.name', 'Cadouri');
    });

    it('still shows an archived category by id (history)', function () {
        actingAs($this->user)->getJson("/api/v1/categories/{$this->gifts->id}")->assertOk()->assertJsonPath('data.name', 'Cadouri');
    });

    it('archives and restores', function () {
        actingAs($this->user)->postJson("/api/v1/categories/{$this->food->id}/archive")->assertOk();
        actingAs($this->user)->getJson('/api/v1/categories?kind=expense')->assertJsonCount(0, 'data');

        actingAs($this->user)->postJson("/api/v1/categories/{$this->gifts->id}/restore")->assertOk();
        actingAs($this->user)->getJson('/api/v1/categories?kind=expense')->assertJsonPath('data.0.name', 'Cadouri');
    });

    it('deletes an unused category', function () {
        actingAs($this->user)->deleteJson("/api/v1/categories/{$this->food->id}")->assertNoContent();

        expect(Category::query()->forUser($this->user)->count())->toBe(2);
    });

    it('never deletes a used category: archive it instead', function () {
        TransactionsTable::insert([
            'user_id' => $this->user->id,
            'account_id' => strtolower((string) Str::ulid()),
            'category_id' => $this->food->id,
        ]);

        actingAs($this->user)
            ->deleteJson("/api/v1/categories/{$this->food->id}")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Categoria e folosită, deci nu poate fi ștearsă. O poți arhiva.', 'errors' => []]);

        actingAs($this->user)->getJson("/api/v1/categories/{$this->food->id}")->assertJsonPath('data.deletable', false);
    });

    it('rejects an unknown kind filter', function () {
        actingAs($this->user)->getJson('/api/v1/categories?kind=transfer')->assertUnprocessable();
    });
});

describe('access', function () {
    it('answers 401 without a session and 403 to an unverified user', function () {
        $this->getJson('/api/v1/categories')->assertUnauthorized();
        $this->postJson('/api/v1/categories', categoryPayload())->assertUnauthorized();

        actingAs(User::factory()->unverified()->create())->getJson('/api/v1/categories')->assertForbidden();
    });
});

describe('isolation', function () {
    beforeEach(function () {
        $this->theirs = Category::factory()->for($this->user)->create(['name' => 'Categoria lui A']);
    });

    it('hides another user\'s category on every endpoint with an id', function (string $method, string $suffix, array $payload) {
        $this->assertIsolated($this->theirs, $method, "/api/v1/categories/{$this->theirs->id}{$suffix}", $payload);
    })->with([
        'show' => ['GET', '', []],
        'update' => ['PATCH', '', ['name' => 'x']],
        'delete' => ['DELETE', '', []],
        'archive' => ['POST', '/archive', []],
        'restore' => ['POST', '/restore', []],
    ]);

    it('does not list another user\'s categories', function () {
        actingAs(User::factory()->create())
            ->getJson('/api/v1/categories?with_archived=1')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonMissing(['id' => $this->theirs->id]);
    });

    it('does not treat another user\'s category name as taken', function () {
        actingAs(User::factory()->create())
            ->postJson('/api/v1/categories', categoryPayload(['name' => 'Categoria lui A']))
            ->assertCreated();
    });
});
