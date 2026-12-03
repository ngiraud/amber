<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Session\FindDailySessionGaps;
use App\Data\TimeRange;
use App\Http\Requests\Session\ListSessionGapsRequest;
use Illuminate\Http\JsonResponse;

class SessionGapController extends Controller
{
    public function __invoke(ListSessionGapsRequest $request, FindDailySessionGaps $action): JsonResponse
    {
        $gaps = $action->handle($request->getDate(), $request->getExceptedSession());

        return response()->json(['gaps' => $gaps->map(fn (TimeRange $gap): array => $gap->toArray())]);
    }
}
