<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Something the restaurant buys and keeps: a bag of rice, a keg of lager, a bottle of gin. */
class StockItem extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'on_hand'];

    public const CATEGORIES = ['food' => 'Food', 'beer' => 'Beer & cider', 'wine' => 'Wine', 'spirits' => 'Spirits', 'soft' => 'Soft drinks', 'hot' => 'Tea & coffee',
        'deli' => 'Deli & grocery', 'bakery' => 'Bakery & cakes', 'retail' => 'Retail & merchandise', 'beauty' => 'Beauty & spa products', 'spa' => 'Spa supplies (used in treatments)', 'gifts' => 'Gifts & hampers',
        'packaging' => 'Packaging & takeaway', 'supplies' => 'Cleaning & supplies', 'other' => 'Other'];

    /** Kinds usually sold as they are, so new items in them start ticked for the till. */
    public const RETAIL = ['deli', 'bakery', 'retail', 'beauty', 'gifts'];
    public const UNITS = ['each' => 'each', 'g' => 'grams', 'ml' => 'ml'];

    /** Handy sizes when setting up drinks. Name => [unit, base units]. */
    public const PACKS = [
        'Bottle 70cl' => ['ml', 700], 'Bottle 75cl' => ['ml', 750], 'Bottle 1 litre' => ['ml', 1000], 'Bottle 33cl' => ['ml', 330], 'Can 330ml' => ['ml', 330],
        'Keg 30 litres' => ['ml', 30000], 'Keg 50 litres' => ['ml', 50000], 'Cask 9 gallons' => ['ml', 40914], 'Bag-in-box 10 litres' => ['ml', 10000],
        'Kilo' => ['g', 1000], 'Case of 24' => ['each', 24], 'Case of 12' => ['each', 12], 'Each' => ['each', 1],
        'Pack of 6' => ['each', 6], 'Box of 10' => ['each', 10], 'Box of 50' => ['each', 50], 'Sleeve of 100' => ['each', 100], 'Roll' => ['each', 1], 'Jar' => ['each', 1], 'Bag 250g' => ['g', 250], 'Bag 1kg' => ['g', 1000],
    ];

    /** Common measures for recipes. Label => base units. */
    public const MEASURES = ['Pint (568ml)' => 568, 'Half (284ml)' => 284, 'Single 25ml' => 25, 'Double 50ml' => 50, 'Wine 125ml' => 125, 'Wine 175ml' => 175, 'Wine 250ml' => 250, 'Bottle 750ml' => 750, 'Shot 35ml' => 35];

    protected function casts(): array
    {
        return ['pack_size' => 'float', 'on_hand' => 'float', 'par' => 'float', 'reorder_packs' => 'float', 'sell_qty' => 'float', 'track' => 'boolean', 'sell_on_till' => 'boolean', 'active' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function moves() { return $this->hasMany(StockMove::class)->latest('created_at'); }

    /** Cost of one base unit, in pence (fractions allowed). */
    public function unitCost(): float
    {
        return $this->pack_size > 0 ? $this->pack_cost_pence / $this->pack_size : 0.0;
    }

    public function value(): int { return $this->track === false ? 0 : (int) round(max(0, $this->on_hand) * $this->unitCost()); }
    public function low(): bool { return $this->track !== false && $this->par !== null && $this->on_hand < $this->par; }

    /** "3 bottles + 250 ml", "12.5 kg", "40 each". */
    public function show(float $qty): string
    {
        if ($this->pack_size > 1 && $this->pack_name !== 'each') {
            $packs = floor(abs($qty) / $this->pack_size);
            $rest = abs($qty) - $packs * $this->pack_size;
            $sign = $qty < 0 ? '−' : '';
            $p = $packs ? $sign . (int) $packs . ' ' . $this->pack_name . ($packs == 1 ? '' : 's') : '';
            $r = $rest >= 0.5 ? self::amount($rest, $this->unit) : '';
            return trim($p . ($p && $r ? ' + ' : ($r && $sign && ! $p ? $sign : '')) . $r) ?: '0';
        }
        return self::amount($qty, $this->unit);
    }

    public static function amount(float $qty, string $unit): string
    {
        return match ($unit) {
            'g' => abs($qty) >= 1000 ? round($qty / 1000, 2) . ' kg' : round($qty) . ' g',
            'ml' => abs($qty) >= 1000 ? round($qty / 1000, 2) . ' l' : round($qty) . ' ml',
            default => rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') . ' each',
        };
    }
}
