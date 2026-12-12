<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Money\Amount;
use App\Domain\Money\AmountParser;
use App\Domain\Money\SupportedCurrencies;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transactions\IndexTransactionsRequest;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TransactionWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /**
     * Newest first, filtered (T1), paginated. `meta` also carries (M2/5 decision):
     * - `summary`: over the whole filtered set — confirmed and planned counts, and the confirmed expenses in
     *   lei ("cheltuit", T1 desktop);
     * - `day_totals`: for each day on this page, the net in lei of the whole day's confirmed income and
     *   expenses (transfers move money between own accounts and are left out).
     * Amounts still pending without any rate count as 0 until converted.
     */
    public function index(IndexTransactionsRequest $request): AnonymousResourceCollection
    {
        $user = $this->user($request);
        $filters = $request->validated();

        $page = $this->filtered($user, $filters)
            ->with(self::RELATIONS)
            ->orderByDesc('occurred_on')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? IndexTransactionsRequest::PER_PAGE))
            ->withQueryString();

        $this->writer->retryPending($user, $page->items());

        $days = collect($page->items())->map(fn (Transaction $t) => $t->occurred_on->toDateString())->unique()->values();

        return TransactionResource::collection($page)->additional(['meta' => [
            'summary' => $this->summary($user, $filters),
            'day_totals' => $this->dayTotals($user, $filters, array_values($days->all())),
        ]]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return HasMany<Transaction, User>
     */
    private function filtered(User $user, array $filters): HasMany
    {
        return $user->transactions()
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('occurred_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('occurred_on', '<=', $to))
            ->when($filters['account_id'] ?? null, fn (Builder $query, string $id) => $query->where(
                fn (Builder $where) => $where->where('account_id', strtolower($id))->orWhere('counter_account_id', strtolower($id)),
            ))
            ->when($filters['category_id'] ?? null, fn (Builder $query, string $id) => $query->where('category_id', strtolower($id)))
            ->when($filters['kind'] ?? null, fn (Builder $query, string $kind) => $query->where('kind', $kind))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(trim((string) ($filters['q'] ?? '')), fn (Builder $query, string $text) => $this->search($query, $text));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{confirmed_count: int, planned_count: int, spent: array{amount_minor: int, currency: string, formatted: string}}
     */
    private function summary(User $user, array $filters): array
    {
        $row = $this->filtered($user, $filters)
            ->toBase()
            ->selectRaw("count(*) filter (where status = 'confirmed') as confirmed_count")
            ->selectRaw("count(*) filter (where status = 'planned') as planned_count")
            ->selectRaw("coalesce(sum(amount_base_minor) filter (where status = 'confirmed' and kind = 'expense'), 0) as spent_minor")
            ->first();

        return [
            'confirmed_count' => (int) ($row->confirmed_count ?? 0),
            'planned_count' => (int) ($row->planned_count ?? 0),
            'spent' => Amount::ofMinor((int) ($row->spent_minor ?? 0), SupportedCurrencies::BASE)->toArray(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $days
     * @return list<array{date: string, total: array{amount_minor: int, currency: string, formatted: string}}>
     */
    private function dayTotals(User $user, array $filters, array $days): array
    {
        if ($days === []) {
            return [];
        }

        $totals = $this->filtered($user, $filters)
            ->toBase()
            ->where('status', 'confirmed')
            ->whereIn('kind', ['income', 'expense'])
            ->whereIn('occurred_on', $days)
            ->groupBy('occurred_on')
            ->selectRaw('occurred_on::text as day')
            ->selectRaw("coalesce(sum(case when kind = 'income' then amount_base_minor else -amount_base_minor end), 0) as net_minor")
            ->pluck('net_minor', 'day');

        return array_values(array_map(fn (string $day) => [
            'date' => $day,
            'total' => Amount::ofMinor((int) ($totals[$day] ?? 0), SupportedCurrencies::BASE)->toArray(),
        ], array_filter($days, fn (string $day) => isset($totals[$day]))));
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
