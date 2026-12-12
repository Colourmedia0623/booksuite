<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A digital menu board: one or more TV screens showing parts of the menu. */
class MenuBoard extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'token'];

    /** Starting looks. Solid colours only; every value can be changed. */
    public const TEMPLATES = [
        'cafe' => ['name' => 'Bright café', 'blurb' => 'White screens, two-tone headings, photos', 'bg' => '#ffffff', 'panel' => '#f4efe6', 'ink' => '#2a2420', 'muted' => '#6f665e', 'accent' => '#c8102e', 'head' => 'script', 'body' => 'futura', 'style' => 'cafe'],
        'street' => ['name' => 'Street food', 'blurb' => 'Label headings, round photos, bright splashes', 'bg' => '#eef1f4', 'panel' => '#1f2a37', 'ink' => '#1c232b', 'muted' => '#5d6873', 'accent' => '#ffd60a', 'head' => 'futura', 'body' => 'jakarta', 'style' => 'street'],
        'chalk' => ['name' => 'Deli chalkboard', 'blurb' => 'Slate board, chalky lettering', 'bg' => '#263028', 'panel' => '#2e3a31', 'ink' => '#f1ece1', 'muted' => '#b9b5a8', 'accent' => '#e8c872', 'head' => 'chalk', 'body' => 'jakarta', 'style' => 'chalk'],
        'bold' => ['name' => 'Bold takeaway', 'blurb' => 'Black, big type, bright prices', 'bg' => '#111111', 'panel' => '#d7263d', 'ink' => '#ffffff', 'muted' => '#c9c9c9', 'accent' => '#ffd23f', 'head' => 'futura', 'body' => 'futura', 'style' => 'bold'],
        'fresh' => ['name' => 'Fresh deli', 'blurb' => 'Cream paper, elegant serif', 'bg' => '#f7f3ea', 'panel' => '#ffffff', 'ink' => '#23302a', 'muted' => '#6d6a60', 'accent' => '#5f6d52', 'head' => 'didot', 'body' => 'georgia', 'style' => 'fresh'],
        'photo' => ['name' => 'Photo grid', 'blurb' => 'Dishes as photo cards', 'bg' => '#1b1b1d', 'panel' => '#2a2a2d', 'ink' => '#ffffff', 'muted' => '#a9a9ae', 'accent' => '#ff8a3d', 'head' => 'avenir', 'body' => 'avenir', 'style' => 'photo'],
        'kraft' => ['name' => 'Kraft paper', 'blurb' => 'Brown paper, stamped headings', 'bg' => '#c8a274', 'panel' => '#d6b48a', 'ink' => '#2b2118', 'muted' => '#4e3d2c', 'accent' => '#8b2e1d', 'head' => 'typewriter', 'body' => 'typewriter', 'style' => 'kraft'],
        'neon' => ['name' => 'Night market', 'blurb' => 'Dark with bright neon colours', 'bg' => '#0e1116', 'panel' => '#171c24', 'ink' => '#f4f6fb', 'muted' => '#9aa3b2', 'accent' => '#ff4f7b', 'head' => 'rounded', 'body' => 'jakarta', 'style' => 'neon'],
        'market' => ['name' => 'Light market', 'blurb' => 'White with coloured section bars', 'bg' => '#ffffff', 'panel' => '#2f5d50', 'ink' => '#1f2421', 'muted' => '#6b716c', 'accent' => '#2f5d50', 'head' => 'rounded', 'body' => 'jakarta', 'style' => 'market'],
    ];

    /** One-click colourways: [name, bg, panel, ink, muted, accent]. */
    public const PALETTES = [
        ['Slate & gold', '#263028', '#2e3a31', '#f1ece1', '#b9b5a8', '#e8c872'],
        ['Black & red', '#111111', '#d7263d', '#ffffff', '#c9c9c9', '#ffd23f'],
        ['Cream & sage', '#f7f3ea', '#ffffff', '#23302a', '#6d6a60', '#5f6d52'],
        ['White & red', '#ffffff', '#f4efe6', '#2a2420', '#6f665e', '#c8102e'],
        ['Navy & coral', '#13233a', '#1c3150', '#f3f5f8', '#a8b3c4', '#ff7a59'],
        ['Forest & lime', '#14301f', '#1d4029', '#f2f7ee', '#aac2a8', '#c6ef5a'],
        ['Plum & peach', '#3a1f3d', '#4a2a4e', '#fbf1ec', '#cdb3c9', '#ffb38a'],
        ['Kraft & rust', '#c8a274', '#d6b48a', '#2b2118', '#4e3d2c', '#8b2e1d'],
        ['Grey & yellow', '#eef1f4', '#1f2a37', '#1c232b', '#5d6873', '#ffd60a'],
        ['Teal & cream', '#0f4c4a', '#155e5b', '#fdf8ee', '#a9c9c4', '#ffcf70'],
        ['Charcoal & orange', '#1b1b1d', '#2a2a2d', '#ffffff', '#a9a9ae', '#ff8a3d'],
        ['Ink & pink', '#0e1116', '#171c24', '#f4f6fb', '#9aa3b2', '#ff4f7b'],
    ];

    public const OPTIONS = ['photos' => true, 'descriptions' => true, 'dietary' => true, 'currency' => true, 'soldout' => 'mark', 'logo' => true, 'footer' => 'Order at the counter', 'clock' => false, 'rotate' => 8];

    protected function casts(): array
    {
        return ['screens' => 'array', 'style' => 'array', 'promo' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    protected static function booted(): void
    {
        static::creating(fn ($b) => $b->token ??= Str::random(32));
    }

    /** Template values with this board's own changes on top. */
    public function look(): array
    {
        $t = self::TEMPLATES[$this->template] ?? self::TEMPLATES['chalk'];
        $s = array_merge($t, self::OPTIONS, array_filter($this->style ?? [], fn ($v) => $v !== null && $v !== ''));
        foreach (['bg', 'panel', 'ink', 'muted', 'accent'] as $c) {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', (string) $s[$c])) { $s[$c] = $t[$c]; }
        }
        foreach (['head', 'body'] as $f) {
            if (! isset(MenuPrint::FONTS[$s[$f]])) { $s[$f] = $t[$f]; }
        }
        $s['style'] = $t['style'];
        return $s;
    }

    public function screenCount(): int
    {
        return max(1, count($this->screens ?? []));
    }

    public function screenUrl(int $n): string
    {
        return route('public.board', [$this->token, $n]);
    }

    /** Split a menu's sections over the screens, keeping the menu order and roughly the same number of dishes on each. */
    public static function autoSplit(Restaurant $r, array $menuIds, int $screens): array
    {
        $sections = MenuSection::whereIn('menu_id', $menuIds)->withCount(['items' => fn ($q) => $q->whereNotNull('price_pence')])->get()
            ->sortBy(fn ($s) => [array_search($s->menu_id, $menuIds), $s->sort, $s->id])->filter(fn ($s) => $s->items_count > 0)->values();
        $total = max(1, $sections->sum('items_count'));
        $out = array_fill(0, $screens, []);
        $i = 0; $sum = 0;
        foreach ($sections as $s) {
            if ($i < $screens - 1 && $sum >= $total / $screens * ($i + 1)) { $i++; }
            $out[$i][] = $s->id;
            $sum += $s->items_count;
        }
        return array_map(fn ($ids) => ['mode' => 'menu', 'title' => '', 'sections' => $ids, 'columns' => 'auto', 'promo_panel' => false], $out);
    }

    /**
     * Size prices for a dish, e.g. ['Small' => 300, 'Large' => 380], from a "choose 1" option group whose choices add to the price.
     * Null when the dish has no sizes.
     */
    public static function sizes(MenuItem $i): ?array
    {
        foreach ($i->options ?? [] as $g) {
            if ((int) ($g['min'] ?? 0) === 1 && (int) ($g['max'] ?? 0) === 1 && count($g['choices'] ?? []) >= 2 && count($g['choices']) <= 4
                && preg_match('/size|cup|portion|glass|measure/i', (string) ($g['name'] ?? ''))) {
                $out = [];
                foreach ($g['choices'] as $c) { $out[$c['name']] = (int) $i->price_pence + (int) ($c['price_pence'] ?? 0); }
                return $out;
            }
        }
        return null;
    }

    /** What one screen shows. */
    public function screenData(int $n): array
    {
        $cfg = ($this->screens ?? [])[$n - 1] ?? null;
        abort_unless($cfg, 404);
        $ids = array_map('intval', $cfg['sections'] ?? []);
        $sections = MenuSection::with(['items' => fn ($q) => $q->whereNotNull('price_pence')->orderBy('sort')->orderBy('id')])
            ->whereIn('id', $ids)->whereHas('menu', fn ($q) => $q->where('restaurant_id', $this->restaurant_id))->get()
            ->sortBy(fn ($s) => array_search($s->id, $ids))->values();
        $hide = $this->look()['soldout'] === 'hide';
        $sections->each(fn ($s) => $s->setRelation('items', $s->items->filter(fn ($i) => ! $hide || $i->available)->values()));
        $promo = MenuItem::where('restaurant_id', $this->restaurant_id)->whereIn('id', array_map('intval', $this->promo ?? []))->whereNotNull('price_pence')
            ->where('available', true)->get()->sortBy(fn ($i) => array_search($i->id, $this->promo ?? []))->values();
        return ['cfg' => $cfg + ['mode' => 'menu', 'columns' => 'auto', 'title' => ''], 'sections' => $sections->filter(fn ($s) => $s->items->isNotEmpty())->values(), 'promo' => $promo];
    }

    /** Changes when the board or any dish changes, so screens know to refresh. */
    public function version(): string
    {
        $items = MenuItem::where('restaurant_id', $this->restaurant_id)->selectRaw('MAX(updated_at) m, SUM(available) a, COUNT(*) c')->first();
        return md5($this->updated_at . '|' . $items->m . '|' . $items->a . '|' . $items->c);
    }
}
