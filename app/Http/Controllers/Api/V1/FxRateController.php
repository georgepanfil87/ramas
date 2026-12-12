<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Fx\FxService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Fx\FxRateRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/fx/rate?currency=EUR&date=2027-01-06 — the BNR rate a transaction would get (docs/domeniu.md
 * §2), so T4 can prefill the received amount of a transfer between currencies (M2/5 decision).
 * Same selection rule, same "today" (users.timezone) as saving.
 */
class FxRateController extends Controller
{
    public function __invoke(FxRateRequest $request, FxService $fx): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $quote = $fx->rateFor($data['currency'], $data['date'], $user->timezone);

        return new JsonResponse(['data' => [
            'currency' => $quote->currency,
            'date' => $data['date'],
            'rate' => $quote->rate,
            'rate_date' => $quote->rateDate?->toDateString(),
            'source' => $quote->source,
            'status' => $quote->status,
            'estimated' => $quote->estimated,
        ]]);
    }
}
