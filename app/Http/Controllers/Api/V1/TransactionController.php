<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Money\AmountParser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\IndexTransactionsRequest;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TransactionWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * /api/v1/transactions (T1–T4). Every transaction, account and category is loaded through the
 * authenticated user: another user's transaction answers 404, another user's account or category fails
 * validation (TransactionRequest).
 */
class TransactionController extends Controller
{
    private const RELATIONS = ['account', 'counterAccount', 'category'];

    public function __construct(private readonly TransactionWriter $writer) {}

    /** Newest first, filtered (T1), paginated. */
    public function index(IndexTransactionsRequest $request): AnonymousResourceCollection
    {
        $user = $this->user($request);
        $filters = $request->validated();

        $page = $user->transactions()
            ->with(self::RELATIONS)
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('occurred_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('occurred_on', '<=', $to))
            ->when($filters['account_id'] ?? null, fn (Builder $query, string $id) => $query->where(
                fn (Builder $where) => $where->where('account_id', strtolower($id))->orWhere('counter_account_id', strtolower($id)),
            ))
            ->when($filters['category_id'] ?? null, fn (Builder $query, string $id) => $query->where('category_id', strtolower($id)))
            ->when($filters['kind'] ?? null, fn (Builder $query, string $kind) => $query->where('kind', $kind))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(trim((string) ($filters['q'] ?? '')), fn (Builder $query, string $text) => $this->search($query, $text))
            ->orderByDesc('occurred_on')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? IndexTransactionsRequest::PER_PAGE))
            ->withQueryString();

        $this->writer->retryPending($user, $page->items());

        return TransactionResource::collection($page);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = $this->writer->create($this->user($request), $request->validated());

        return (new TransactionResource($transaction->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $id): TransactionResource
    {
        $transaction = $this->find($request, $id, 'view');
        $this->writer->retryPending($this->user($request), [$transaction]);

        return new TransactionResource($transaction->load(self::RELATIONS));
    }

    public function update(UpdateTransactionRequest $request, string $id): TransactionResource
    {
        $transaction = $this->find($request, $id, 'update');
        $this->writer->update($this->user($request), $transaction, $request->validated(), array_keys($request->all()));

        return new TransactionResource($transaction->refresh()->load(self::RELATIONS));
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->find($request, $id, 'delete')->delete();

        return response()->noContent();
    }

    /**
     * Description, merchant or notes containing the text (case-insensitive), or — when the text reads as an
     * amount ("49,99") — that exact amount, sent or received (M2/4 decision, mockup T1).
     *
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    private function search(Builder $query, string $text): Builder
    {
        $pattern = '%'.addcslashes($text, '\\%_').'%';
        $minor = AmountParser::toMinor($text);

        return $query->where(function (Builder $where) use ($pattern, $minor): void {
            $where->where('description', 'ilike', $pattern)
                ->orWhere('merchant', 'ilike', $pattern)
                ->orWhere('notes', 'ilike', $pattern);

            if ($minor !== null) {
                $where->orWhere('amount_minor', $minor)->orWhere('counter_amount_minor', $minor);
            }
        });
    }

    private function find(Request $request, string $id, string $ability): Transaction
    {
        $transaction = $this->user($request)->transactions()->findOrFail($id);
        Gate::authorize($ability, $transaction);

        return $transaction;
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
