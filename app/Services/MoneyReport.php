<?php

namespace App\Services;

use App\Models\Check;
use App\Models\CheckItem;
use App\Models\CheckPayment;
use App\Models\Restaurant;
use App\Models\SpaAppointment;
use App\Models\Stay;
use App\Models\StayCharge;
use App\Models\StockItem;
use Carbon\CarbonImmutable;

/**
 * The money for a period, across the whole business: what came in and how (takings), what was sold
 * where (sales by department), VAT on till sales, and what's still owed. All amounts in pence.
 */
class MoneyReport
{
    public const METHODS = ['cash' => 'Cash', 'card' => 'Card machine', 'card_machine' => 'Card machine', 'stripe' => 'Online / pay by phone', 'online' => 'Online / pay by phone', 'voucher' => 'Gift vouchers redeemed', 'bank' => 'Bank transfer', 'other' => 'Other'];
    private const DRINKS = ['beer', 'wine', 'spirits', 'soft', 'hot'];

    public function build(Restaurant $r, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $tz = $r->timezone ?: 'Europe/London';
        // Real timestamps (payments, closed bills) are kept in UTC; the venue's days run on its own clock.
        $a = CarbonImmutable::parse($from->format('Y-m-d') . ' 00:00:00', $tz)->utc();
        $b = CarbonImmutable::parse($to->format('Y-m-d') . ' 23:59:59', $tz)->utc();
        $wallA = $from->startOfDay();
        $wallB = $to->endOfDay();

        $takings = [];   // [source][method] => pence
        $add = function (string $source, string $method, int $p) use (&$takings) {
            if ($p) {
                $m = self::METHODS[$method] ?? ucfirst($method);
                $takings[$source][$m] = ($takings[$source][$m] ?? 0) + $p;
            }
        };

        // ---- Till
        $pays = CheckPayment::whereHas('check', fn ($q) => $q->where('restaurant_id', $r->id))->where('status', 'done')->whereBetween('created_at', [$a, $b])->get();
        $tips = 0;
        $toRooms = 0;
        foreach ($pays as $p) {
            if ($p->method === 'room') {
                $toRooms += $p->amount_pence + $p->tip_pence; // moved to a room bill, paid at check-out
                continue;
            }
            $add('Till', $p->method, $p->amount_pence);
            $tips += $p->tip_pence;
        }
        $checks = Check::where('restaurant_id', $r->id)->where('status', 'paid')->whereBetween('closed_at', [$a, $b])->with('items', 'restaurant')->get();
        $stock = StockItem::where('restaurant_id', $r->id)->pluck('category', 'id');
        $svcArea = \App\Models\SpaService::where('restaurant_id', $r->id)->pluck('area', 'id');
        $areaName = fn ($k) => ($k ?: 'spa') === 'spa' ? 'Spa treatments & products' : (\App\Support\Leisure::AREAS[$k][0] ?? 'Leisure');
        $dept = [];
        $vat = [];
        $discounts = 0;
        $service = 0;
        $voids = 0;
        foreach ($checks as $c) {
            $sub = $c->subtotal();
            $factor = $sub > 0 ? ($sub - $c->discount()) / $sub : 1;
            $discounts += $c->discount();
            $service += $c->service();
            foreach ($c->items as $i) {
                if ($i->status === 'void') {
                    $voids += $i->qty * $i->unit_pence;
                    continue;
                }
                if ($i->spa_appointment_id) {
                    continue; // a spa booking paid on the till: counted under Spa below
                }
                $key = match (true) {
                    (bool) $i->spa_service_id => $areaName($svcArea[$i->spa_service_id] ?? 'spa'),
                    (bool) $i->stock_item_id => in_array($stock[$i->stock_item_id] ?? '', self::DRINKS, true) ? 'Drinks' : (($stock[$i->stock_item_id] ?? '') === 'beauty' ? 'Spa treatments & products' : 'Shop & retail'),
                    (bool) $i->menu_item_id => (int) $i->course === 9 ? 'Drinks' : 'Food',
                    default => 'Other till sales',
                };
                $dept[$key] = ($dept[$key] ?? 0) + (int) round($i->qty * $i->unit_pence * $factor);
            }
            foreach ($c->vat() as $rate => $row) {
                $vat[$rate]['gross'] = ($vat[$rate]['gross'] ?? 0) + (int) round($row['gross'] ?? $row[0] ?? 0);
                $vat[$rate]['vat'] = ($vat[$rate]['vat'] ?? 0) + (int) round($row['vat'] ?? $row[1] ?? 0);
            }
        }
        if ($service) {
            $dept['Service charge'] = $service;
        }

        // ---- Rooms
        $roomNights = 0;
        $nightsSold = 0;
        if ($r->allows('stays')) {
            $stays = Stay::where('restaurant_id', $r->id)->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
                ->where('arrival', '<=', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->get();
            foreach ($stays as $s) {
                foreach ((array) $s->nights as $n) {
                    $d = $n['date'] ?? null;
                    if ($d && $d >= $from->format('Y-m-d') && $d <= $to->format('Y-m-d')) {
                        $roomNights += (int) ($n['pence'] ?? 0);
                        $nightsSold++;
                    }
                }
            }
            if ($roomNights) {
                $dept['Rooms'] = $roomNights;
            }
            $charges = StayCharge::whereHas('stay', fn ($q) => $q->where('restaurant_id', $r->id))->whereBetween('created_at', [$a, $b])->get();
            $extras = $charges->where('kind', 'charge')->whereNull('method')->reject(fn ($c) => str_contains((string) $c->description, '(spa,'))->sum('amount_pence');
            if ($extras) {
                $dept['Room extras'] = (int) $extras;
            }
            foreach ($charges->where('kind', 'payment')->where('method', '!=', 'room') as $c) {
                $add('Room bills', $c->method ?: 'other', (int) $c->amount_pence);
            }
            foreach ($charges->where('kind', 'refund') as $c) {
                $add('Room bills', $c->method ?: 'other', -abs((int) $c->amount_pence));
            }
        }

        // ---- Spa bookings (wherever they were paid)
        $spaCost = 0;
        $spaDone = 0;
        if ($r->allows('leisure')) {
            $appts = SpaAppointment::where('restaurant_id', $r->id)->whereBetween('starts_at', [$wallA, $wallB])->whereIn('status', ['completed', 'arrived', 'booked'])
                ->with('service.products.stock')->get();
            $done = $appts->where('status', 'completed');
            $spaDone = $done->count();
            foreach ($done->groupBy('area') as $ak => $list) {
                $sum = (int) $list->sum('price_pence') + (int) $list->sum(fn ($x) => $x->service?->chargedPence() ?? 0);
                if ($sum) {
                    $dept[$areaName($ak)] = ($dept[$areaName($ak)] ?? 0) + $sum;
                }
            }
            $spaCost = (int) round($done->sum(fn ($x) => $x->service?->productCost() ?? 0));
            $onTill = CheckItem::whereNotNull('spa_appointment_id')->pluck('spa_appointment_id')->all();
            $prepaid = $appts->where('paid', true)->where('to_room', false)->reject(fn ($x) => in_array($x->id, $onTill, true))->sum('price_pence');
            $add('Spa & leisure bookings', 'online', (int) $prepaid);
        }

        // ---- Online orders, table deposits, gift vouchers
        $orders = \App\Models\Order::where('restaurant_id', $r->id)->where('paid', 'paid')->whereBetween('placed_at', [$a, $b])->sum('total_pence');
        if ($orders) {
            $add('Online orders', 'online', (int) $orders);
            $dept['Online orders'] = (int) $orders;
        }
        $deps = \App\Models\Booking::where('restaurant_id', $r->id)->whereIn('paid', ['paid', 'kept'])->whereBetween('created_at', [$a, $b])->sum('deposit_pence');
        $add('Table booking deposits', 'online', (int) $deps);
        $vouchers = \App\Models\Voucher::where('restaurant_id', $r->id)->whereIn('status', ['active', 'used', 'expired'])->whereNotIn('paid_by', ['free', 'import'])->whereBetween('created_at', [$a, $b])->get();
        foreach ($vouchers as $v) {
            $add('Gift vouchers sold', $v->paid_by === 'online' ? 'online' : $v->paid_by, (int) $v->value_pence);
        }

        // ---- Totals and what's owed
        $byMethod = [];
        foreach ($takings as $rows) {
            foreach ($rows as $m => $p) {
                $byMethod[$m] = ($byMethod[$m] ?? 0) + $p;
            }
        }
        arsort($byMethod);
        arsort($dept);
        $redeemed = $byMethod[self::METHODS['voucher']] ?? 0;
        $owed = [
            'Open till bills' => (int) Check::where('restaurant_id', $r->id)->where('status', 'open')->with('items', 'payments', 'restaurant')->get()->sum(fn ($c) => $c->due()),
            'Room bills still to pay (in house or left)' => $r->allows('stays') ? (int) Stay::where('restaurant_id', $r->id)->whereIn('status', ['checked_in', 'checked_out'])->with('charges')->get()->sum(fn ($s) => max(0, $s->balance())) : 0,
            'Gift voucher balances still to be spent' => (int) \App\Models\Voucher::where('restaurant_id', $r->id)->where('status', 'active')->sum('balance_pence'),
        ];
        ksort($vat);

        return [
            'takings' => $takings, 'byMethod' => $byMethod, 'moneyIn' => array_sum($byMethod) - $redeemed, 'redeemed' => $redeemed,
            'dept' => $dept, 'sales' => array_sum($dept), 'vat' => $vat, 'tips' => $tips, 'toRooms' => $toRooms,
            'discounts' => $discounts, 'voids' => $voids, 'bills' => $checks->count(),
            'nightsSold' => $nightsSold, 'roomNights' => $roomNights, 'spaDone' => $spaDone, 'spaCost' => $spaCost,
            'owed' => array_filter($owed),
        ];
    }
}
