<?php

namespace App\Http\Controllers;

use App\Models\CardAttempt;
use App\Services\CardMachines\CardMachines;
use Illuminate\Http\Request;

/**
 * SumUp tells us when a Solo payment finishes by calling the return_url we gave it, which carries the
 * attempt's own long random token. The result must also name the same SumUp transaction.
 */
class CardHooksController extends Controller
{
    public function __invoke(Request $request, string $token, CardMachines $cm)
    {
        $a = CardAttempt::where('token', $token)->where('provider', 'sumup')->first();
        if (! $a) {
            return response()->json(['ok' => true]);
        }
        $p = (array) $request->input('payload', []);
        if (($p['client_transaction_id'] ?? null) !== $a->external_ref) {
            return response()->json(['ok' => true]);
        }
        $status = strtolower((string) ($p['status'] ?? ''));
        if ($status === 'successful') {
            // Check with SumUp too; if its transaction list can't say yet, the signed-off result stands:
            // only SumUp and BookSuite know this attempt's token and transaction id.
            $a = $cm->refresh($a);
            if (! $a->done()) {
                $cm->settle($a, 'succeeded', null, $a->external_ref);
            }
        } elseif ($status === 'failed') {
            $cm->settle($a, 'failed', 'The payment didn’t go through.');
        }
        return response()->json(['ok' => true]);
    }
}
