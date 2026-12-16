<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A bill on the till. Money is always in pence; prices include VAT, as in the UK. */
class Check extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'number'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime', 'loyalty_redeem' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function table() { return $this->belongsTo(Table::class); }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function items() { return $this->hasMany(CheckItem::class)->orderBy('course')->orderBy('id'); }
    public function payments() { return $this->hasMany(CheckPayment::class)->orderBy('id'); }
    public function loyaltyCard() { return $this->belongsTo(LoyaltyCard::class); }
    public function openedBy() { return $this->belongsTo(PosStaff::class, 'opened_by'); }

    public function label(): string
    {
        $t = $this->getRelationValue('table');
        return $t ? $t->name : ($this->name ?: 'Bill #' . $this->number);
    }

    public function subtotal(): int
    {
        return (int) $this->items->where('status', '!=', 'void')->sum(fn ($i) => $i->qty * $i->unit_pence);
    }

    public function discount(): int { return min($this->subtotal(), (int) $this->discount_pence); }

    public function service(): int
    {
        return (int) round(($this->subtotal() - $this->discount()) * $this->service_percent / 100);
    }

    public function total(): int { return $this->subtotal() - $this->discount() + $this->service(); }

    public function tips(): int
    {
        return (int) $this->payments->where('status', 'done')->sum('tip_pence');
    }

    public function payUrl(): string
    {
        if (! $this->pay_token) {
            $this->forceFill(['pay_token' => \Illuminate\Support\Str::random(40)])->save();
        }
        return route('public.bill', $this->pay_token);
    }

    public function paid(): int
    {
        return (int) $this->payments->where('status', 'done')->sum('amount_pence');
    }

    public function due(): int { return max(0, $this->total() - $this->paid()); }

    /**
     * VAT in each rate, after spreading the discount across lines in proportion.
     * Service charge is treated as standard rated. Returns [rate => [gross, vat]].
     */
    public function vat(): array
    {
        $sub = $this->subtotal();
        $factor = $sub > 0 ? ($sub - $this->discount()) / $sub : 1;
        $out = [];
        $key = fn ($x) => \App\Support\Region::rateKey((float) $x);
        foreach ($this->items->where('status', '!=', 'void') as $i) {
            $gross = $i->qty * $i->unit_pence * $factor;
            $out[$key($i->vat_rate)][0] = ($out[$key($i->vat_rate)][0] ?? 0) + $gross;
        }
        // A compulsory service charge is standard-rated; a discretionary one is outside the scope of VAT.
        if ($this->service() && ! $this->restaurant?->setting('service_optional')) {
            $std = $key(max(array_map('floatval', array_keys(\App\Support\Region::of($this->restaurant)['rates']))));
            $out[$std][0] = ($out[$std][0] ?? 0) + $this->service();
        }
        foreach ($out as $rate => [$gross]) {
            $out[$rate] = [(int) round($gross), (int) round($gross * (float) $rate / (100 + (float) $rate))];
        }
        ksort($out, SORT_NUMERIC);
        return $out;
    }
}
