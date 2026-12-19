<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One way of sending an order: where it goes, how it's priced. */
class ShippingMethod extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const ZONES = ['mainland' => 'UK mainland', 'highlands' => 'Scottish Highlands', 'ni' => 'Northern Ireland', 'islands' => 'Islands (Scottish islands, Isle of Man, Isle of Wight, Scilly, Channel Islands)'];
    public const RATES = ['flat' => 'Flat fee', 'weight' => 'By weight', 'value' => 'By order value', 'item' => 'Per item'];

    protected function casts(): array
    {
        return ['shops' => 'array', 'zones' => 'array', 'areas' => 'array', 'counties' => 'array', 'bands' => 'array', 'active' => 'boolean'];
    }

    /**
     * Does it go to this address? Each limit it has must match: the area (mainland, Highlands…), the postcode area or
     * district ("LA" covers LA1–LA23; "LA9" just that district), and the county.
     */
    public function goesTo(string $postcode, string $zone, ?string $county): bool
    {
        if ($this->zones && ! in_array($zone, (array) $this->zones, true)) { return false; }
        if ($this->areas) {
            $pc = strtoupper(preg_replace('/\s+/', '', $postcode));
            preg_match('/^([A-Z]{1,2})(\d[A-Z\d]?)?/', $pc, $m);
            $area = $m[1] ?? ''; $district = $area . preg_replace('/[^\d].*$/', '', substr($pc, strlen($area)));
            $hit = false;
            foreach ((array) $this->areas as $a) {
                $a = strtoupper(preg_replace('/\s+/', '', (string) $a));
                if ($a === '') { continue; }
                if (preg_match('/^[A-Z]{1,2}$/', $a) ? $a === $area : ($a === $district || str_starts_with($pc, $a))) { $hit = true; break; }
            }
            if (! $hit) { return false; }
        }
        if ($this->counties) {
            $c = strtolower(trim((string) $county));
            if ($c === '' || ! in_array($c, array_map(fn ($x) => strtolower(trim((string) $x)), (array) $this->counties), true)) { return false; }
        }
        return true;
    }

    public function forShop(?int $shopId): bool
    {
        $ids = array_map('intval', (array) ($this->shops ?? []));
        return ! $ids || ($shopId && in_array($shopId, $ids, true));
    }

    /** What it costs for this parcel, or null when it can't take it (too heavy, past the last band). */
    public function priceFor(int $grams, int $spend, int $items): ?int
    {
        if ($this->max_grams && $grams > $this->max_grams) { return null; }
        if ($this->free_over_pence && $spend >= $this->free_over_pence) { return 0; }
        switch ($this->rate) {
            case 'item': return (int) $this->price_pence * max(1, $items);
            case 'weight': $by = $grams; break;
            case 'value': $by = $spend; break;
            default: return (int) $this->price_pence;
        }
        $bands = collect((array) ($this->bands ?? []))->filter(fn ($b) => is_array($b) && count($b) >= 2)->sortBy(fn ($b) => (int) $b[0])->values();
        foreach ($bands as $b) { if ($by <= (int) $b[0]) { return (int) $b[1]; } }
        return null;
    }

    /** "Up to 2kg £4.95 · up to 5kg £7.95", for the admin list. */
    public function summary(): string
    {
        $m = fn ($p) => '£' . number_format($p / 100, 2);
        $s = match ($this->rate) {
            'item' => $m($this->price_pence) . ' per item',
            'weight' => collect((array) $this->bands)->map(fn ($b) => 'up to ' . rtrim(rtrim(number_format($b[0] / 1000, 2), '0'), '.') . 'kg ' . $m($b[1]))->implode(' · '),
            'value' => collect((array) $this->bands)->map(fn ($b) => 'orders up to ' . $m($b[0]) . ': ' . $m($b[1]))->implode(' · '),
            default => $m($this->price_pence),
        };
        return $s . ($this->free_over_pence ? ' · free over ' . $m($this->free_over_pence) : '');
    }
}
