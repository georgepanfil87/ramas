<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Fx\LatestRates;
use App\Domain\Money\AccountBalances;
use App\Domain\Money\Amount;
use App\Domain\Money\SupportedCurrencies;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\StoreAccountRequest;
use App\Http\Requests\Accounts\UpdateAccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use App\Models\User;
use App\Support\ResourceUsage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * /api/v1/accounts (S3). Every account is loaded through the authenticated user (skill api-endpoint):
 * another user's account answers 404.
 */
class AccountController extends Controller
{
    public function __construct(private readonly LatestRates $rates) {}

    /** Active accounts (selectors); `?with_archived=1` adds the archived ones (S3, history). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $accounts = $this->user($request)->accounts()
            ->when(! $request->boolean('with_archived'), fn ($query) => $query->whereNull('archived_at'))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('created_at')
            ->get();

        $this->withBalances($request, $accounts->values()->all());

        return AccountResource::collection($accounts)->additional(['meta' => [
            'total' => $this->total($accounts->whereNull('archived_at')->all()),
        ]]);
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validated();

        $account = new Account(['name' => $data['name'], 'type' => $data['type']]);
        $account->user_id = $user->id;
        $account->opening_balance = Amount::ofMinor($data['opening_balance_minor'], $data['currency']);
        // "Sold actual" is the balance today, in the user's time zone (CLAUDE.md §4).
        $account->opening_date = Carbon::now($user->timezone)->startOfDay();
        $account->save();

        $this->withBalances($request, [$account]);

        return (new AccountResource($account))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $id): AccountResource
    {
        $account = $this->find($request, $id, 'view');
        $this->withBalances($request, [$account]);

        return new AccountResource($account);
    }

    public function update(UpdateAccountRequest $request, string $id): AccountResource
    {
        $account = $this->find($request, $id, 'update');
        $data = $request->validated();

        if (isset($data['currency']) && $data['currency'] !== $account->currency) {
            if (ResourceUsage::accountHasTransactions($account)) {
                throw ValidationException::withMessages(['currency' => __('resources.accounts.currency_locked')]);
            }

            // Same balance digits, new currency (the opening balance is in the account's currency).
            $account->opening_balance = Amount::ofMinor($account->opening_balance_minor, $data['currency']);
        }

        $account->fill(array_intersect_key($data, array_flip(['name', 'type'])))->save();
        $account->refresh();
        $this->withBalances($request, [$account]);

        return new AccountResource($account);
    }

    /** Only an unused account can be deleted; a used one is archived instead (§3). */
    public function destroy(Request $request, string $id): Response|JsonResponse
    {
        $account = $this->find($request, $id, 'delete');

        if (ResourceUsage::accountIsUsed($account)) {
            return new JsonResponse(['message' => __('resources.accounts.in_use'), 'errors' => new \stdClass], 409);
        }

        $account->delete();

        return response()->noContent();
    }

    public function archive(Request $request, string $id): AccountResource
    {
        $account = $this->find($request, $id, 'update');
        $account->archived_at ??= now();
        $account->save();
        $this->withBalances($request, [$account]);

        return new AccountResource($account);
    }

    public function restore(Request $request, string $id): AccountResource
    {
        $account = $this->find($request, $id, 'update');
        $account->archived_at = null;
        $account->save();
        $this->withBalances($request, [$account]);

        return new AccountResource($account);
    }

    /**
     * Balances (one aggregated query for all the user's accounts) and their RON equivalent at the latest
     * BNR rate, attached to the accounts for the response (M2/6).
     *
     * @param  array<array-key, Account>  $accounts
     */
    private function withBalances(Request $request, array $accounts): void
    {
        $user = $this->user($request);
        $single = count($accounts) === 1 ? reset($accounts) : null;
        $balances = AccountBalances::forUser($user, $single?->id);

        foreach ($accounts as $account) {
            $account->currentBalance = Amount::ofMinor($balances[$account->id] ?? $account->opening_balance_minor, $account->currency);
            $account->currentBalanceQuote = $account->currency === SupportedCurrencies::BASE
                ? null
                : $this->rates->quote($account->currency, $user->timezone);
            $account->currentBalanceBase = $account->currentBalanceQuote === null
                ? $account->currentBalance
                : $account->currentBalanceQuote->toBase($account->currentBalance);
        }
    }

    /**
     * "Total ≈ 12.839,05 lei · curs BNR 4,9750" (S3): the active accounts in RON, with the rates used.
     * `complete` is false when a foreign-currency balance has no rate at all yet.
     *
     * @param  array<array-key, Account>  $accounts
     * @return array{amount: array{amount_minor: int, currency: string, formatted: string}, complete: bool, rates: list<array{currency: string, rate: string|null, rate_date: string|null, status: string}>}
     */
    private function total(array $accounts): array
    {
        $total = Amount::zero();
        $complete = true;
        $rates = [];

        foreach ($accounts as $account) {
            if ($account->currentBalanceBase === null) {
                $complete = false;
            } else {
                $total = $total->plus($account->currentBalanceBase);
            }

            $quote = $account->currentBalanceQuote;
            if ($quote !== null && ! isset($rates[$account->currency])) {
                $rates[$account->currency] = [
                    'currency' => $account->currency,
                    'rate' => $quote->rate,
                    'rate_date' => $quote->rateDate?->toDateString(),
                    'status' => $quote->status,
                ];
            }
        }

        return ['amount' => $total->toArray(), 'complete' => $complete, 'rates' => array_values($rates)];
    }

    private function find(Request $request, string $id, string $ability): Account
    {
        $account = $this->user($request)->accounts()->findOrFail($id);
        Gate::authorize($ability, $account);

        return $account;
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
