<?php

namespace Tests\Fixtures;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test-only user-owned model, used to exercise BelongsToUser, OwnedByUserPolicy and assertIsolated()
 * before the first real module model exists. Its table is created inside the test transaction.
 *
 * @property string $id
 * @property string $user_id
 * @property string $body
 */
class Note extends Model
{
    use BelongsToUser, HasUlids;

    protected $table = 'test_notes';

    protected $fillable = ['body'];

    public static function createTable(): void
    {
        Schema::create('test_notes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('body');
            $table->timestamps();
        });
    }
}
