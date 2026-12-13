<?php

namespace App\Services;

use App\Models\Check;
use App\Models\CheckItem;
use App\Models\CheckPayment;
use App\Models\Till;
use App\Models\User;
use App\Models\ZReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cashing up a till. An X report is the figures so far; a Z report closes them off, so the next
 * one starts from here. The first till also takes anything recorded before there were several.
 */
class CashUp
{
    public const METHODS = ['card' => 'Card machine', 'cash' => 'Cash', 'stripe' => 'Paid by phone', 'room' => 'Charged to rooms'];

    /** Where the next report starts: the last Z on this till, or the start of today. */
    public function from(Till $till): CarbonImmutable
    {
        $last = $till->zReports()->first();
        if ($last) {
            return CarbonImmutable::parse($last->to_at);
        }
        $r = $till->restaurant;
        $wall = $r->wallNow();
        return CarbonImmutable::now()->subSeconds((int) $wall->startOfDay()->diffInSeconds($wall, true));
    }

    public function figures(Till $till, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $r = $till->restaurant;
        $from ??= $this->from($till);
        $to ??= CarbonImmutable::now();
        $main = $till->isMain();
        $onTill = function (Builder $q, string $col = 'till_id') use ($till, $main) {
            $q->where(fn ($w) => $main ? $w->where($col, $till->id)->orWhereNull($col) : $w->where($col, $till->id));
        };

        // Money taken on this till.
        $pays = CheckPayment::query()->where('status', 'done')->where('created_at', '>', $from)->where('created_at', '<=', $to)
            ->whereHas('check', fn ($q) => $q->where('restaurant_id', $r->id))
            ->tap(fn ($q) => $onTill($q))->get();
        $methods = [];
        foreach (self::METHODS as $key => $label) {
            $set = $pays->where('method', $key);
            $methods[$key] = ['label' => $label, 'count' => $set->count(), 'amount' => (int) $set->sum('amount_pence'), 'tips' => (int) $set->sum('tip_pence')];
        }

        // Bills closed on this till.
        $checks = Check::with('items', 'payments', 'restaurant')->where('restaurant_id', $r->id)->where('status', 'paid')
            ->where('closed_at', '>', $from)->where('closed_at', '<=', $to)->tap(fn ($q) => $onTill($q))->get();
        $vat = [];
        foreach ($checks as $c) {
            foreach ($c->vat() as $rate => [$gross, $v]) {
                $vat[$rate] = [($vat[$rate][0] ?? 0) + $gross, ($vat[$rate][1] ?? 0) + $v];
            }
        }
        ksort($vat);
        $gross = (int) $checks->sum(fn ($c) => $c->subtotal());
        $covers = (int) $checks->sum('covers');
        $sales = [
            'bills' => $checks->count(), 'covers' => $covers, 'gross' => $gross,
            'discounts' => (int) $checks->sum(fn ($c) => $c->discount()), 'service' => (int) $checks->sum(fn ($c) => $c->service()),
            'net' => (int) $checks->sum(fn ($c) => $c->total()),
        ];
        $sales['per_cover'] = $covers ? (int) round($sales['net'] / $covers) : null;

        // Voids and cancelled bills.
        $voided = CheckItem::where('status', 'void')->where('updated_at', '>', $from)->where('updated_at', '<=', $to)
            ->whereHas('check', fn ($q) => $q->where('restaurant_id', $r->id)->tap(fn ($q2) => $onTill($q2)))->get();
        $cancelled = Check::where('restaurant_id', $r->id)->where('status', 'void')->where('closed_at', '>', $from)->where('closed_at', '<=', $to)->tap(fn ($q) => $onTill($q))->count();

        // Best sellers.
        $top = $checks->flatMap(fn ($c) => $c->items->where('status', '!=', 'void'))->groupBy('name')
            ->map(fn ($g, $name) => ['name' => $name, 'qty' => (int) $g->sum('qty'), 'amount' => (int) $g->sum(fn ($i) => $i->qty * $i->unit_pence)])
            ->sortByDesc('amount')->take(10)->values()->all();

        $cash = $methods['cash'];
        $float = (int) $till->float_pence;
        $data = [
            'till' => $till->name, 'from' => $from->toIso8601String(), 'to' => $to->toIso8601String(),
            'methods' => $methods,
            'taken' => (int) $pays->where('method', '!=', 'room')->sum('amount_pence'), 'tips' => (int) $pays->sum('tip_pence'),
            'sales' => $sales, 'vat' => $vat,
            'voids' => ['count' => (int) $voided->sum('qty'), 'amount' => (int) $voided->sum(fn ($i) => $i->qty * $i->unit_pence)],
            'cancelled' => $cancelled,
            'open' => Check::where('restaurant_id', $r->id)->where('status', 'open')->tap(fn ($q) => $onTill($q))->count(),
            'top' => $top,
            'float' => $float,
            'expected_cash' => $float + $cash['amount'] + $cash['tips'],
        ];

        // Online and kiosk orders are paid through BookSuite, not the till: shown on the first till for the full picture.
        if ($main) {
            $orders = $r->orders()->where('created_at', '>', $from)->where('created_at', '<=', $to)->whereNotIn('status', ['pending_payment', 'cancelled'])->get();
            $data['orders'] = [
                'online' => ['count' => $orders->where('type', '!=', 'kiosk')->count(), 'amount' => (int) $orders->where('type', '!=', 'kiosk')->sum('total_pence')],
                'kiosk' => ['count' => $orders->where('type', 'kiosk')->count(), 'amount' => (int) $orders->where('type', 'kiosk')->sum('total_pence')],
            ];
        }
        return $data;
    }

    /** Closes the till off: saves a numbered Z report. */
    public function close(Till $till, User $by, int $countedPence, ?string $note): ZReport
    {
        return DB::transaction(function () use ($till, $by, $countedPence, $note) {
            $r = $till->restaurant;
            DB::select('SELECT GET_LOCK(?, 10)', ['zreport-' . $r->id]);
            $from = $this->from($till);
            $to = CarbonImmutable::now();
            $data = $this->figures($till, $from, $to);
            $data['counted'] = $countedPence;
            $data['over_short'] = $countedPence - $data['expected_cash'];
            $data['by'] = $by->name;
            $z = new ZReport(['from_at' => $from, 'to_at' => $to, 'float_pence' => $data['float'], 'cash_counted_pence' => $countedPence, 'data' => $data, 'note' => $note ? mb_substr($note, 0, 255) : null]);
            $z->forceFill(['restaurant_id' => $r->id, 'till_id' => $till->id, 'number' => (int) ZReport::where('restaurant_id', $r->id)->max('number') + 1])->save();
            DB::select('SELECT RELEASE_LOCK(?)', ['zreport-' . $r->id]);
            return $z;
        });
    }
}
