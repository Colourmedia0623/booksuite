<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A food order: from a table's QR code, for collection or for delivery. */
class Order extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'token', 'number'];

    public const STATUSES = ['pending_payment' => 'Waiting for payment', 'new' => 'New', 'preparing' => 'Being prepared', 'ready' => 'Ready', 'done' => 'Done', 'cancelled' => 'Cancelled'];

    protected function casts(): array
    {
        return ['collect_at' => 'immutable_datetime', 'placed_at' => 'datetime', 'ready_at' => 'datetime', 'packed_at' => 'datetime', 'dispatched_at' => 'datetime', 'billing' => 'array', 'shipping' => 'array', 'dispatch_on' => 'date'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function table() { return $this->belongsTo(Table::class); }
    public function stay() { return $this->belongsTo(Stay::class); }
    public function items() { return $this->hasMany(OrderItem::class); }

    public function url(): string { return route('public.order.status', $this->token); }
    public function total(): string { return Booking::money($this->total_pence); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function label(): string { return '#' . $this->number . ($this->type === 'table' ? ' · ' . ($this->getRelationValue('table')?->name ?? 'Table') : (['delivery' => ' · Delivery', 'post' => ' · Delivery', 'kiosk' => ' · Kiosk', 'room' => ' · Room service'][$this->type] ?? ' · Collection')); }
    /**
     * The items as the customer reads them: the same thing, on the same day, to the same place and with no message
     * of its own, shown once with its count ("4 × The Fellside hamper"). The order itself keeps every line.
     * [[OrderItem $first, int $qty, int $pence], ...]
     */
    public function shownLines(): array
    {
        $out = [];
        foreach ($this->items as $i) {
            $key = $i->notes ? 'own-' . $i->id : json_encode([$i->menu_item_id, $i->name, $i->options, $i->unit_pence, $i->dispatch_on?->format('Y-m-d'), $i->ship_to]);
            if (isset($out[$key])) { $out[$key][1] += (int) $i->qty; $out[$key][2] += $i->lineTotal(); continue; }
            $out[$key] = [$i, (int) $i->qty, $i->lineTotal()];
        }
        return array_values($out);
    }

    public function dineLabel(): ?string { return ['eatin' => 'Eat in', 'takeaway' => 'Take away'][$this->dine] ?? null; }

    /** What the items came to, before any money off, postage or delivery. */
    public function itemsTotal(): int
    {
        return (int) $this->total_pence - (int) $this->delivery_fee_pence - (int) $this->post_pence + (int) $this->discount_pence + (int) $this->member_pence + (int) $this->points_pence;
    }

    /** Still to pay by card: the total less what a gift voucher paid. */
    public function dueOnline(): int
    {
        return max(0, (int) $this->total_pence + (int) $this->tip_pence - (int) $this->voucher_pence);
    }

    /** Money off and postage, for receipts: [label, pence]. */
    public function adjustments(): array
    {
        $l = [];
        if ($this->discount_pence) { $l[] = ['Discount' . ($this->discount_code_id ? ' (' . (\App\Models\DiscountCode::whereKey($this->discount_code_id)->value('code') ?? 'code') . ')' : ''), -(int) $this->discount_pence]; }
        if ($this->member_pence) { $l[] = ['Card member discount', -(int) $this->member_pence]; }
        if ($this->points_pence) { $l[] = [$this->points_used . ' loyalty points', -(int) $this->points_pence]; }
        if ($this->post_pence) { $l[] = ['Delivery', (int) $this->post_pence]; }
        if ($this->voucher_pence) { $l[] = ['Paid by gift voucher', -(int) $this->voucher_pence]; }
        return $l;
    }

    public function shop() { return $this->belongsTo(Shop::class); }

    /** Sub-orders (parcels), when it's split by address or gift message. */
    public function parcels() { return $this->hasMany(OrderParcel::class)->orderBy('seq'); }

    /** The billing address on one line, if the customer gave one. */
    public function billingLine(): ?string
    {
        $b = (array) ($this->billing ?? []);
        return $b ? implode(', ', array_filter([$b['name'] ?? '', $b['address'] ?? '', $b['town'] ?? '', $b['county'] ?? '', $b['postcode'] ?? ''])) : null;
    }

    /** When to collect or deliver, with the day unless it's today: "5:30pm", "5:30pm on Sat 20 Dec". $fmt: the time's format. */
    public function whenLabel(string $fmt = 'g:ia'): ?string
    {
        if (! $this->collect_at) { return null; }
        $today = $this->restaurant?->wallNow()->format('Y-m-d') ?? now()->format('Y-m-d');
        $day = $this->collect_at->format('Y-m-d');
        $tomorrow = \Carbon\CarbonImmutable::parse($today)->addDay()->format('Y-m-d');
        return $this->collect_at->format($fmt) . ($day === $today ? '' : ($day === $tomorrow ? ' tomorrow' : ' on ' . $this->collect_at->format('D j M')));
    }

    /**
     * VAT included in the order, by rate: [rate => [gross, vat]]. Empty when the business isn't registered or hides it.
     * Discounts, member savings and points lower the goods proportionally; a gift voucher is a way of paying, so it doesn't.
     * Postage and delivery take the rate set in Tax & VAT, or are split across the goods' rates.
     */
    public function vatLines(): array
    {
        $r = $this->restaurant;
        if (! $r || ! $r->vatRegistered() || $r->setting('receipt_vat') === false) { return []; }
        $key = fn ($x) => \App\Support\Region::rateKey((float) $x);
        $std = \App\Support\Region::of($r)['rate'];
        $goods = [];
        foreach ($this->items as $i) {
            $rate = $key($i->menuItem?->vat_rate ?? $std);
            $goods[$rate] = ($goods[$rate] ?? 0) + $i->lineTotal();
        }
        $sum = array_sum($goods);
        if (! $sum) { return []; }
        $factor = max(0, $sum - (int) $this->discount_pence - (int) $this->member_pence - (int) $this->points_pence) / $sum;
        $out = [];
        foreach ($goods as $rate => $g) { $out[$rate] = $g * $factor; }
        $carriage = (int) $this->post_pence + (int) $this->delivery_fee_pence;
        if ($carriage) {
            $own = $r->setting('tax_default_post');
            if ($own !== null && $own !== '') { $out[$key($own)] = ($out[$key($own)] ?? 0) + $carriage; }
            else { foreach ($goods as $rate => $g) { $out[$rate] = ($out[$rate] ?? 0) + $carriage * $g / $sum; } }
        }
        ksort($out, SORT_NUMERIC);
        return collect($out)->map(fn ($g, $rate) => [(int) round($g), (int) round($g * (float) $rate / (100 + (float) $rate))])->filter(fn ($v) => $v[0] > 0)->all();
    }
}
