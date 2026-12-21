<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MenuItem extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    /** Short label, full name. */
    public const DIETARY = [
        'vegan' => ['VG', 'Vegan'],
        'vegetarian' => ['V', 'Vegetarian'],
        'gluten_free' => ['GF', 'Gluten-free'],
        'dairy_free' => ['DF', 'Dairy-free'],
        'nut_free' => ['NF', 'Nut-free'],
        'halal' => ['H', 'Halal'],
        'spicy' => ['🌶', 'Heat 1: mild'],
        'spicy2' => ['🌶🌶', 'Heat 2: medium'],
        'spicy3' => ['🌶🌶🌶', 'Heat 3: hot'],
    ];

    /** The heat levels among the labels: a dish has one of them at most. */
    public const HEAT = ['spicy' => 1, 'spicy2' => 2, 'spicy3' => 3];

    /** The 14 allergens UK food businesses must tell customers about. */
    public const ALLERGENS = [
        'celery' => 'Celery',
        'gluten' => 'Cereals containing gluten',
        'crustaceans' => 'Crustaceans',
        'eggs' => 'Eggs',
        'fish' => 'Fish',
        'lupin' => 'Lupin',
        'milk' => 'Milk',
        'molluscs' => 'Molluscs',
        'mustard' => 'Mustard',
        'nuts' => 'Tree nuts',
        'peanuts' => 'Peanuts',
        'sesame' => 'Sesame',
        'soya' => 'Soya',
        'sulphites' => 'Sulphur dioxide and sulphites',
    ];

    /** A product sold as it is, or a hamper filled with products: not a dish. */
    public function isProduct(): bool { return in_array($this->kind, ['product', 'hamper'], true); }

    protected static function booted(): void
    {
        // Hampers fill from products: when a product changes, the hampers' lists change with it.
        $sync = function (MenuItem $i) {
            if (in_array($i->kind, ['product', 'hamper'], true) && ! \App\Support\Hampers::$busy && $i->restaurant_id) {
                \App\Support\Hampers::rebuild($i->restaurant_id);
            }
        };
        static::saved($sync);
        static::deleted($sync);
    }

    protected function casts(): array
    {
        return ['variants' => 'array', 'hamper_fill' => 'array', 'hamper_limits' => 'array', 'kit' => 'array', 'hamper_size' => 'integer', 'dietary' => 'array', 'allergens' => 'array', 'options' => 'array', 'available' => 'boolean', 'on_menu_page' => 'boolean', 'takeaway' => 'boolean', 'ways' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function section() { return $this->belongsTo(MenuSection::class, 'menu_section_id'); }
    public function recipe() { return $this->hasMany(RecipeLine::class); }
    public function photos() { return $this->hasMany(ProductPhoto::class)->orderBy('sort')->orderBy('id'); }

    /** Every photo, main one first: for the product page. */
    /** A hamper the customer fills: a big choose-several list. */
    public function isFillHamper(): bool
    {
        return collect((array) $this->options)->contains(fn ($g) => (int) ($g['max'] ?? 0) >= 3 && count((array) ($g['choices'] ?? [])) > 6);
    }

    /**
     * The option groups the till offers, by their place in the options list. A hamper's "fill it" list is for
     * the website only: in the shop the basket rings up on its own and each thing in it is scanned separately.
     */
    public function tillGroups(): array
    {
        $keep = [];
        foreach ((array) $this->options as $gi => $g) {
            $fill = ($g['name'] ?? '') === \App\Support\Hampers::FILL || ((int) ($g['max'] ?? 0) >= 3 && count((array) ($g['choices'] ?? [])) > 6);
            if (! ($fill && ($this->kind === 'hamper' || $this->isFillHamper()))) { $keep[] = $gi; }
        }
        return $keep;
    }

    public const WAYS = ['collection' => 'Collected', 'delivery' => 'Delivered locally', 'post' => 'Sent by post'];

    /** The ways it can reach the customer online; null: every way its shop offers. */
    public function waysAllowed(): ?array
    {
        $w = array_values(array_intersect(array_keys(self::WAYS), (array) $this->ways));
        return $this->ways === null || count($w) === 3 ? null : $w;
    }

    /** Sold as a gift online (gift message, its own address, delivery and dispatch date), or as a plain shop item. */
    public function soldAsGift(): bool
    {
        return $this->sell_as ? $this->sell_as === 'gift' : $this->isFillHamper();
    }

    /** What's in a ready-made hamper, one thing a line. */
    public function inside(): array
    {
        if ($this->isKit()) { return $this->kitParts()->map(fn ($p) => ($p['qty'] > 1 ? $p['qty'] . ' × ' : '') . $p['item']->name)->all(); }
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->contents))));
    }

    public function gallery(): array
    {
        return array_values(array_filter(array_merge([$this->photoUrl()], $this->photos->map(fn ($p) => $p->url())->all())));
    }

    /** Has sizes or weights to choose from. */
    public function hasVariants(): bool { return count((array) ($this->variants ?? [])) > 1; }

    public function collections() { return $this->belongsToMany(Collection::class, 'collection_items')->withPivot('sort')->orderBy('collections.sort'); }
    /** A product's own stock count (a stock item made for it), if it keeps one. */
    public function ownStock() { return $this->hasOne(StockItem::class); }

    /** How a product's stock is kept: 'own' count, 'link' to a stock item, or 'none'. With the stock line. */
    public function inventory(): array
    {
        $line = $this->recipe->whereNull('option')->first();
        if (! $line && $this->hasVariants()) {
            // Sizes with their own counts: report the total across them.
            $lines = $this->recipe->whereNotNull('option')->filter(fn ($l) => $l->stockItem && $l->stockItem->menu_item_id === $this->id);
            if ($lines->isNotEmpty()) {
                $sum = new StockItem(['name' => $this->name, 'unit' => 'each', 'track' => true, 'par' => (float) $lines->first()->stockItem->par]);
                $sum->setRawAttributes(array_merge($sum->getAttributes(), ['on_hand' => $lines->sum(fn ($l) => (float) $l->stockItem->on_hand), 'menu_item_id' => $this->id]));
                return ['mode' => 'own', 'line' => new RecipeLine(['qty' => 1]), 'item' => $sum];
            }
        }
        if (! $line || ! $line->stockItem) { return ['mode' => 'none', 'line' => null, 'item' => null]; }
        return ['mode' => $line->stockItem->menu_item_id === $this->id ? 'own' : 'link', 'line' => $line, 'item' => $line->stockItem];
    }

    /** Tracked and none left: sold out in the shop and on the till. */
    /** A kit's parts: [['item' => MenuItem, 'qty' => n], ...] in order (parts that no longer exist are left out). */
    public function kitParts(): \Illuminate\Support\Collection
    {
        $rows = collect((array) $this->kit)->filter(fn ($r) => ! empty($r['id']));
        if ($rows->isEmpty()) { return collect(); }
        $items = static::with('recipe.stockItem')->whereIn('id', $rows->pluck('id'))->get()->keyBy('id');
        return $rows->map(fn ($r) => isset($items[(int) $r['id']]) ? ['item' => $items[(int) $r['id']], 'qty' => max(1, (int) ($r['qty'] ?? 1))] : null)->filter()->values();
    }

    public function isKit(): bool { return ! empty($this->kit); }

    /** The parts stopping a kit being made up: switched off, or not enough in stock. Names, empty when it can be. */
    public function kitShort(int $kits = 1): array
    {
        $out = [];
        foreach ($this->kitParts() as $p) {
            $m = $p['item']; $inv = $m->inventory();
            $need = (float) ($inv['line']->qty ?? 1) * $p['qty'] * $kits;
            if (! $m->available || ($inv['item'] && $inv['item']->track !== false && (float) $inv['item']->on_hand < $need)) { $out[] = $m->name; }
        }
        return $out;
    }

    public function outOfStock(): bool
    {
        if ($this->isKit()) { return (bool) $this->kitShort(); }
        $inv = $this->inventory();
        return $inv['item'] && $inv['item']->track !== false && (float) $inv['item']->on_hand < (float) $inv['line']->qty;
    }

    /** What the ingredients cost, in pence, for the plain dish (no options). */
    public function cost(?array $choices = null): float
    {
        return (float) $this->recipe->sum(fn ($l) => ($l->option === null ? 1 : count(array_keys($choices ?? [], $l->option, true))) * $l->qty * ($l->stockItem?->unitCost() ?? 0));
    }

    /** The price as customers see it: with VAT, without, or both (Tax & VAT settings). Customers always pay with VAT. */
    public function shownPrice(?Restaurant $r = null): ?string
    {
        if ($this->price_pence === null) { return null; }
        $r ??= $this->restaurant;
        $mode = $r && $r->vatRegistered() ? ($r->setting('tax_display') ?: 'inc') : 'inc';
        if ($mode === 'inc') { return $this->price(); }
        $rate = (float) ($this->vat_rate ?? \App\Support\Region::of($r)['rate']);
        $net = \App\Support\Region::money((int) round($this->price_pence / (1 + $rate / 100)), $r);
        $tax = \App\Support\Region::of($r)['tax'];
        return $mode === 'ex' ? $net . ' ex ' . $tax : $this->price() . ' (' . $net . ' ex ' . $tax . ')';
    }

    /** Price typed in the form: with VAT as it is, or without VAT (when the business types prices that way), made gross. */
    public static function grossFromEntry(Restaurant $r, float $typed, float $rate): int
    {
        $p = (int) round($typed * 100);
        return $r->vatRegistered() && $r->setting('tax_entry') === 'ex' ? (int) round($p * (1 + $rate / 100)) : $p;
    }

    public function price(): ?string
    {
        return $this->price_pence === null ? null : Booking::money((int) $this->price_pence);
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }

    /** Options as editable text, one group per line: "Size (choose 1): Small, Large +1.50". */
    public function optionsText(): string
    {
        // A hamper's "Fill your hamper" list is made from products, so it isn't typed here.
        return collect($this->options ?? [])->reject(fn ($g) => ($this->kind === 'hamper' && ($g['name'] ?? '') === \App\Support\Hampers::FILL) || ! empty($g['variants']))->map(function ($g) {
            $rule = $g['min'] > 0 && $g['min'] === $g['max'] ? 'choose ' . $g['max'] : ($g['max'] ? 'up to ' . $g['max'] : 'any');
            $choices = collect($g['choices'])->map(fn ($c) => $c['name'] . ($c['price_pence'] ? ' +' . number_format($c['price_pence'] / 100, 2) : ''))->implode(', ');
            return $g['name'] . ' (' . $rule . '): ' . $choices;
        })->implode("\n");
    }

    /** Reads the text form back into option groups. */
    public static function parseOptions(?string $text): array
    {
        $groups = [];
        foreach (preg_split('/\R/', (string) $text) as $line) {
            if (! preg_match('/^\s*([^:(]+?)\s*(?:\(([^)]*)\))?\s*:\s*(.+)$/u', $line, $m)) {
                continue;
            }
            $rule = strtolower(trim($m[2] ?? ''));
            $min = 0; $max = 0;
            if (preg_match('/choose\s+(\d+)/', $rule, $n)) { $min = $max = (int) $n[1]; }
            elseif (preg_match('/up to\s+(\d+)/', $rule, $n)) { $max = (int) $n[1]; }
            $choices = [];
            foreach (explode(',', $m[3]) as $c) {
                $c = trim($c);
                if ($c === '') { continue; }
                $price = 0;
                if (preg_match('/^(.*?)\s*\+\s*[£€$]?\s*(\d+(?:[.,]\d{1,2})?)\s*€?$/u', $c, $p)) { $c = trim($p[1]); $price = (int) round((float) str_replace(',', '.', $p[2]) * 100); }
                $choices[] = ['name' => mb_substr($c, 0, 60), 'price_pence' => $price];
            }
            if ($choices) {
                $groups[] = ['name' => mb_substr(trim($m[1]), 0, 60), 'min' => $min, 'max' => $max, 'choices' => array_slice($choices, 0, 30)];
            }
        }
        return array_slice($groups, 0, 10);
    }
}
