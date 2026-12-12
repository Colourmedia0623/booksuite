<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A printable menu design: a menu, a starting template, and the restaurant's own changes. */
class MenuPrint extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const FONTS = [
        'jakarta' => ['Jakarta (BookSuite sans)', '"Plus Jakarta Sans", "Segoe UI", Helvetica, Arial, sans-serif'],
        'georgia' => ['Georgia (classic serif)', 'Georgia, "Times New Roman", serif'],
        'garamond' => ['Garamond (book serif)', 'Garamond, "EB Garamond", "Palatino Linotype", Palatino, Georgia, serif'],
        'didot' => ['Didot (elegant)', 'Didot, "Bodoni 72", "Bodoni MT", "Playfair Display", Georgia, serif'],
        'helvetica' => ['Helvetica (clean sans)', '"Helvetica Neue", Helvetica, Arial, sans-serif'],
        'avenir' => ['Avenir (modern sans)', 'Avenir, "Avenir Next", "Segoe UI", "Plus Jakarta Sans", sans-serif'],
        'futura' => ['Futura (geometric)', 'Futura, "Century Gothic", "Trebuchet MS", sans-serif'],
        'rounded' => ['Rounded (friendly)', '"Arial Rounded MT Bold", "Varela Round", "Trebuchet MS", sans-serif'],
        'typewriter' => ['Typewriter', '"American Typewriter", "Courier New", Courier, monospace'],
        'chalk' => ['Chalk (hand-drawn)', '"Chalkboard SE", Chalkduster, "Comic Sans MS", "Segoe Print", cursive'],
        'script' => ['Script (headings only)', '"Snell Roundhand", "Brush Script MT", "Segoe Script", cursive'],
    ];

    /** The 12 starting points. Every value can be changed afterwards. */
    public const TEMPLATES = [
        'classic' => ['name' => 'Classic', 'blurb' => 'Centred serif, fine rules', 'head' => 'georgia', 'body' => 'georgia', 'bg' => '#ffffff', 'ink' => '#222222', 'accent' => '#7a5c3e', 'columns' => 1, 'align' => 'center', 'price' => 'right', 'rule' => 'line', 'frame' => 'none', 'case' => 'upper'],
        'bistro' => ['name' => 'Bistro', 'blurb' => 'Cream, two columns, dotted leaders', 'head' => 'didot', 'body' => 'garamond', 'bg' => '#faf4e8', 'ink' => '#2d2620', 'accent' => '#8c2f2f', 'columns' => 2, 'align' => 'left', 'price' => 'dots', 'rule' => 'line', 'frame' => 'none', 'case' => 'upper'],
        'modern' => ['name' => 'Modern', 'blurb' => 'Bold sans, accent bar', 'head' => 'helvetica', 'body' => 'helvetica', 'bg' => '#ffffff', 'ink' => '#111111', 'accent' => '#e2582c', 'columns' => 2, 'align' => 'left', 'price' => 'right', 'rule' => 'bar', 'frame' => 'none', 'case' => 'upper'],
        'chalkboard' => ['name' => 'Chalkboard', 'blurb' => 'Dark board, chalk lettering', 'head' => 'chalk', 'body' => 'chalk', 'bg' => '#23272a', 'ink' => '#f3f1ea', 'accent' => '#f2d16b', 'columns' => 2, 'align' => 'center', 'price' => 'after', 'rule' => 'dash', 'frame' => 'double', 'case' => 'normal'],
        'rustic' => ['name' => 'Rustic', 'blurb' => 'Kraft paper, ornaments', 'head' => 'typewriter', 'body' => 'georgia', 'bg' => '#e9dcc4', 'ink' => '#3b2d20', 'accent' => '#6b4b2a', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'ornament', 'frame' => 'line', 'case' => 'upper'],
        'minimal' => ['name' => 'Minimal', 'blurb' => 'Lots of space, small caps', 'head' => 'avenir', 'body' => 'avenir', 'bg' => '#ffffff', 'ink' => '#333333', 'accent' => '#999999', 'columns' => 1, 'align' => 'left', 'price' => 'after', 'rule' => 'none', 'frame' => 'none', 'case' => 'small'],
        'botanical' => ['name' => 'Botanical', 'blurb' => 'Sage greens, leaf dividers', 'head' => 'garamond', 'body' => 'avenir', 'bg' => '#f4f6ef', 'ink' => '#2f3a2c', 'accent' => '#5f6d52', 'columns' => 2, 'align' => 'center', 'price' => 'right', 'rule' => 'leaf', 'frame' => 'line', 'case' => 'upper'],
        'seaside' => ['name' => 'Seaside', 'blurb' => 'Navy and sea blue', 'head' => 'futura', 'body' => 'avenir', 'bg' => '#f5f9fc', 'ink' => '#13294b', 'accent' => '#2b7bb9', 'columns' => 2, 'align' => 'left', 'price' => 'right', 'rule' => 'wave', 'frame' => 'none', 'case' => 'upper'],
        'cafe' => ['name' => 'Café', 'blurb' => 'Friendly rounded headings', 'head' => 'rounded', 'body' => 'avenir', 'bg' => '#fff8f0', 'ink' => '#3d2f2a', 'accent' => '#d4848a', 'columns' => 2, 'align' => 'left', 'price' => 'right', 'rule' => 'pill', 'frame' => 'none', 'case' => 'normal'],
        'fine' => ['name' => 'Fine dining', 'blurb' => 'Narrow, centred, prices discreet', 'head' => 'didot', 'body' => 'didot', 'bg' => '#ffffff', 'ink' => '#1c1c1c', 'accent' => '#9a8657', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'dot', 'frame' => 'none', 'case' => 'small'],
        'cards' => ['name' => 'Cards', 'blurb' => 'Sections in boxes', 'head' => 'avenir', 'body' => 'avenir', 'bg' => '#f3efe9', 'ink' => '#2b2f27', 'accent' => '#5f6d52', 'columns' => 2, 'align' => 'left', 'price' => 'right', 'rule' => 'card', 'frame' => 'none', 'case' => 'upper'],
        'vintage' => ['name' => 'Vintage', 'blurb' => 'Double frame, script title', 'head' => 'script', 'body' => 'garamond', 'bg' => '#fbf6ea', 'ink' => '#3a2a1c', 'accent' => '#7d2c2c', 'columns' => 1, 'align' => 'center', 'price' => 'dots', 'rule' => 'ornament', 'frame' => 'double', 'case' => 'small'],
    ];

    public const PAPERS = ['A4' => 'A4 (210 × 297 mm)', 'A5' => 'A5 (148 × 210 mm)', 'A3' => 'A3 (297 × 420 mm)', 'DL' => 'DL tall (99 × 210 mm)', 'Letter' => 'US Letter'];

    protected function casts(): array
    {
        return ['design' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function menu() { return $this->belongsTo(Menu::class); }

    /** Template defaults plus anything the restaurant has changed. */
    public static function designFor(string $template, array $changes, Restaurant $r, ?Menu $menu): array
    {
        $t = self::TEMPLATES[$template] ?? self::TEMPLATES['classic'];
        $base = [
            'title' => $r->name, 'subtitle' => $menu?->name ?? 'Menu', 'intro' => '', 'footer' => collect([$r->address, $r->town, $r->phone])->filter()->implode(' · '),
            'paper' => 'A4', 'landscape' => false, 'size' => 100,
            'show_desc' => true, 'show_prices' => true, 'show_currency' => true, 'show_diet' => true, 'show_allergens' => false, 'show_kcal' => false, 'show_notice' => true, 'show_soldout' => false, 'fit' => true,
            'sections' => [], // empty = all
        ] + $t;
        $d = array_merge($base, array_intersect_key($changes, $base));
        $d['columns'] = max(1, min(3, (int) $d['columns']));
        $d['size'] = max(70, min(140, (int) $d['size']));
        foreach (['bg', 'ink', 'accent'] as $c) {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', (string) $d[$c])) {
                $d[$c] = $t[$c];
            }
        }
        foreach (['head', 'body'] as $f) {
            if (! isset(self::FONTS[$d[$f]])) {
                $d[$f] = $t[$f];
            }
        }
        if (! isset(self::PAPERS[$d['paper']])) {
            $d['paper'] = 'A4';
        }
        return $d;
    }
}
