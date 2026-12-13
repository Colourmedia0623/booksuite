<?php

namespace App\Services\CardMachines;

use App\Models\CardAttempt;
use App\Models\CardReader;
use App\Models\Check;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\Till as TillModel;
use App\Services\Till;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Card machines that the till sends amounts to, whichever provider the restaurant uses. */
class CardMachines
{
    public const PROVIDERS = [
        'stripe' => 'Stripe Terminal (WisePOS E, S700)',
        'sumup' => 'SumUp Solo',
        'dojo' => 'Dojo',
    ];

    public function driver(string $provider): Driver
    {
        return match ($provider) {
            'stripe' => app(StripeTerminal::class),
            'sumup' => app(SumUp::class),
            'dojo' => app(Dojo::class),
            default => throw new CardMachineException('Unknown card machine provider.'),
        };
    }

    /** The card machine for this till: the one linked to it, or the restaurant's only one. */
    public function readerFor(Restaurant $r, ?TillModel $till): ?CardReader
    {
        $all = CardReader::where('restaurant_id', $r->id)->get();
        return ($till ? $all->firstWhere('till_id', $till->id) : null) ?? ($all->count() === 1 ? $all->first() : $all->firstWhere('till_id', null));
    }

    public function start(Check $c, ?PosStaff $by, CardReader $reader, int $amount, int $tip, ?TillModel $till): CardAttempt
    {
        // One payment at a time on a card machine.
        $busy = CardAttempt::where('card_reader_id', $reader->id)->whereIn('status', ['pending', 'signature'])->where('created_at', '>', now()->subMinutes(3))->first();
        if ($busy) {
            throw new CardMachineException($reader->name . ' is waiting for another payment. Finish or cancel that one first.');
        }
        $a = new CardAttempt([
            'restaurant_id' => $c->restaurant_id, 'check_id' => $c->id, 'till_id' => $till?->id, 'card_reader_id' => $reader->id, 'staff_id' => $by?->id,
            'provider' => $reader->provider, 'amount_pence' => $amount, 'tip_pence' => $tip, 'status' => 'pending', 'token' => Str::random(40),
        ]);
        $a->save();
        $a->setRelation('check', $c);
        $a->setRelation('reader', $reader);
        try {
            $a->external_ref = $this->driver($reader->provider)->start($a, $reader);
            $a->save();
        } catch (CardMachineException $e) {
            $a->update(['status' => 'failed', 'failure' => mb_substr($e->getMessage(), 0, 255)]);
            throw $e;
        }
        return $a;
    }

    /** Asks the provider how it's going; records the payment on the bill once it's through. */
    public function refresh(CardAttempt $a): CardAttempt
    {
        if ($a->done()) {
            return $a;
        }
        $res = $this->driver($a->provider)->check($a);
        return $this->settle($a, $res['status'], $res['message'] ?? null, $res['ref'] ?? null);
    }

    public function settle(CardAttempt $a, string $status, ?string $message = null, ?string $ref = null): CardAttempt
    {
        return DB::transaction(function () use ($a, $status, $message, $ref) {
            $a = CardAttempt::lockForUpdate()->find($a->id);
            if ($a->done()) {
                return $a;
            }
            if ($status === 'succeeded') {
                $till = app(Till::class);
                $till->onTill = $a->till_id ? TillModel::find($a->till_id) : null;
                $check = Check::with('items', 'payments')->find($a->check_id);
                if ($check->status === 'open') {
                    $p = $till->pay($check, $a->staff, 'card', $a->amount_pence, $a->tip_pence, null, $a->provider === 'stripe' ? $a->external_ref : null);
                    $p->update(['provider' => $a->provider, 'card_ref' => $ref ? mb_substr($ref, 0, 120) : $a->external_ref]);
                    $a->check_payment_id = $p->id;
                }
                $a->status = 'succeeded';
            } elseif (in_array($status, ['failed', 'cancelled', 'signature'], true)) {
                $a->status = $status;
                $a->failure = $message ? mb_substr($message, 0, 255) : null;
            }
            $a->save();
            return $a;
        });
    }

    public function cancel(CardAttempt $a): CardAttempt
    {
        if (! $a->done()) {
            $this->driver($a->provider)->cancel($a);
            // A payment can still go through in the moment before the cancel reaches the machine.
            $res = $this->driver($a->provider)->check($a);
            if (($res['status'] ?? '') === 'succeeded') {
                return $this->settle($a, 'succeeded', null, $res['ref'] ?? null);
            }
            $a->update(['status' => 'cancelled', 'failure' => 'Cancelled on the till.']);
        }
        return $a;
    }

    // ---- Keys, stored encrypted in the restaurant's settings ------------

    public const SECRETS = ['card_sumup_key', 'card_sumup_affiliate', 'card_dojo_key'];

    public static function secret(Restaurant $r, string $k): ?string
    {
        $v = $r->setting($k);
        if (! $v) {
            return null;
        }
        try {
            return Crypt::decryptString($v);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function setSecret(Restaurant $r, string $k, ?string $value): void
    {
        $s = $r->settings ?? [];
        if ($value === null || $value === '') {
            unset($s[$k]);
        } else {
            $s[$k] = Crypt::encryptString(trim($value));
        }
        $r->settings = $s;
    }
}
