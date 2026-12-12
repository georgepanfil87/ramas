<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Money\Amount;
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
    /** Active accounts (selectors); `?with_archived=1` adds the archived ones (S3, history). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $accounts = $this->user($request)->accounts()
            ->when(! $request->boolean('with_archived'), fn ($query) => $query->whereNull('archived_at'))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('created_at')
            ->get();

        return AccountResource::collection($accounts);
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

        return (new AccountResource($account))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $id): AccountResource
    {
        return new AccountResource($this->find($request, $id, 'view'));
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

        return new AccountResource($account->refresh());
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

        return new AccountResource($account);
    }

    public function restore(Request $request, string $id): AccountResource
    {
        $account = $this->find($request, $id, 'update');
        $account->archived_at = null;
        $account->save();

        return new AccountResource($account);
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
