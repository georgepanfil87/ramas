<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Note;
use Tests\Fixtures\NotePolicy;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Note::createTable();
    Gate::policy(Note::class, NotePolicy::class);

    // A minimal resource API, written the way module endpoints must be: load through the user scope,
    // then authorize with the policy.
    Route::middleware(['api', 'auth:sanctum', 'verified'])->prefix('api/v1/_test')->group(function (): void {
        Route::get('notes', fn () => ['data' => Note::query()->get(['id', 'body'])]);
        Route::get('notes/{id}', function (string $id) {
            $note = Note::query()->findOrFail($id);
            Gate::authorize('view', $note);

            return ['data' => $note->only(['id', 'body'])];
        });
        Route::patch('notes/{id}', function (Request $request, string $id) {
            $note = Note::query()->findOrFail($id);
            Gate::authorize('update', $note);
            $note->update(['body' => $request->string('body')->toString()]);

            return ['data' => $note->only(['id', 'body'])];
        });
        Route::delete('notes/{id}', function (string $id) {
            $note = Note::query()->findOrFail($id);
            Gate::authorize('delete', $note);
            $note->delete();

            return response()->noContent();
        });
    });

    $this->owner = User::factory()->create();
    $this->note = Note::forceCreate(['user_id' => $this->owner->id, 'body' => 'a lui A']);
});

it('uses ULIDs as public ids', function () {
    expect($this->note->id)->toBeString()->toHaveLength(26);
});

it('fills user_id with the authenticated user on create', function () {
    $intruder = User::factory()->create();
    Auth::login($intruder);

    $note = Note::create(['body' => 'a lui B']);

    expect($note->user_id)->toBe($intruder->id);
});

it('scopes every query to the authenticated user', function () {
    $intruder = User::factory()->create();
    Note::forceCreate(['user_id' => $intruder->id, 'body' => 'a lui B']);

    Auth::login($intruder);
    expect(Note::query()->pluck('body')->all())->toBe(['a lui B'])
        ->and(Note::query()->find($this->note->id))->toBeNull();

    expect(Note::query()->forUser($this->owner)->pluck('body')->all())->toBe(['a lui A']);
});

it('sees nothing without an authenticated user (fail-closed)', function () {
    expect(Auth::check())->toBeFalse()
        ->and(Note::query()->count())->toBe(0)
        ->and(Note::query()->find($this->note->id))->toBeNull()
        ->and(Note::query()->forUser($this->owner)->count())->toBe(1);
});

it('refuses to create a record for another user', function () {
    Auth::login(User::factory()->create());

    expect(fn () => Note::forceCreate(['user_id' => $this->owner->id, 'body' => 'x']))
        ->toThrow(LogicException::class, 'cannot create a record for another user');
});

it('requires user_id when creating outside a request', function () {
    expect(fn () => Note::create(['body' => 'x']))->toThrow(LogicException::class, 'user_id is required');
});

it('never lets user_id change', function () {
    $other = User::factory()->create();
    Auth::login($this->owner);
    $note = Note::query()->findOrFail($this->note->id);

    expect(fn () => $note->forceFill(['user_id' => $other->id])->save())
        ->toThrow(LogicException::class, 'user_id cannot change');
    expect(Note::query()->forUser($this->owner)->count())->toBe(1);
});

it('lets the owner read the resource', function () {
    actingAs($this->owner)
        ->getJson("/api/v1/_test/notes/{$this->note->id}")
        ->assertOk()
        ->assertJsonPath('data.body', 'a lui A');
});

it('hides another user\'s resource on show, update and delete (assertIsolated)', function () {
    $this->assertIsolated($this->note, 'GET', "/api/v1/_test/notes/{$this->note->id}");
    $this->assertIsolated($this->note, 'PATCH', "/api/v1/_test/notes/{$this->note->id}", ['body' => 'x']);
    $this->assertIsolated($this->note, 'DELETE', "/api/v1/_test/notes/{$this->note->id}");
});

it('does not list another user\'s resources', function () {
    actingAs(User::factory()->create())
        ->getJson('/api/v1/_test/notes')
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonMissing(['id' => $this->note->id]);
});

it('answers 404 from the policy even when the scope is bypassed', function () {
    $intruder = User::factory()->create();

    $response = Gate::forUser($intruder)->inspect('view', $this->note);

    expect($response->denied())->toBeTrue()
        ->and($response->status())->toBe(404);
});
