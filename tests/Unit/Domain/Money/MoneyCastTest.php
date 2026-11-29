<?php

use App\Domain\Money\Amount;
use App\Domain\Money\MoneyCast;
use Illuminate\Database\Eloquent\Model;

/** A model with the column pairs used by transactions: amount_minor + currency, counter_amount_minor + counter_currency. */
function moneyModel(array $attributes = []): Model
{
    $model = new class extends Model
    {
        protected $guarded = [];

        protected function casts(): array
        {
            return [
                'amount' => MoneyCast::class.':amount_minor,currency',
                'counter_amount' => MoneyCast::class.':counter_amount_minor,counter_currency',
            ];
        }
    };

    return $model->setRawAttributes($attributes);
}

it('reads the *_minor + currency pair as an Amount', function () {
    $amount = moneyModel(['amount_minor' => 4999, 'currency' => 'EUR'])->getAttribute('amount');

    expect($amount)->toBeInstanceOf(Amount::class)
        ->and($amount->minor())->toBe(4999)
        ->and($amount->currency())->toBe('EUR');
});

it('reads bigint values that the database driver returns as strings', function () {
    $amount = moneyModel(['amount_minor' => '9007199254740993', 'currency' => 'RON'])->getAttribute('amount');

    expect($amount->minor())->toBe(9_007_199_254_740_993);
});

it('writes back an integer minor amount and the currency', function () {
    $model = moneyModel();
    $model->setAttribute('amount', Amount::ofMinor(24870, 'RON'));

    expect($model->getAttributes())->toBe(['amount_minor' => 24870, 'currency' => 'RON']);
});

it('supports a second pair with its own currency column', function () {
    $model = moneyModel();
    $model->setAttribute('counter_amount', Amount::ofMinor(50000, 'RON'));

    expect($model->getAttributes())->toBe(['counter_amount_minor' => 50000, 'counter_currency' => 'RON']);
});

it('returns null when the amount is missing', function () {
    expect(moneyModel(['currency' => 'RON', 'amount_minor' => null])->getAttribute('amount'))->toBeNull();
});

it('refuses raw numbers: money is set only through Amount', function () {
    moneyModel()->setAttribute('amount', 49.99);
})->throws(InvalidArgumentException::class);

it('refuses a non-integer value read from the database', function () {
    moneyModel(['amount_minor' => '49.99', 'currency' => 'EUR'])->getAttribute('amount');
})->throws(InvalidArgumentException::class);

it('refuses a numeric string beyond int64 instead of saturating it', function () {
    moneyModel(['amount_minor' => '9223372036854775808', 'currency' => 'RON'])->getAttribute('amount');
})->throws(InvalidArgumentException::class, 'amount_minor must be an integer number of minor units.');
