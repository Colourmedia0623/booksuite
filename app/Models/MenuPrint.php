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
        'cormorant' => ['Cormorant (elegant serif)', '"Cormorant Garamond", Garamond, Georgia, serif'],
        'playfair' => ['Playfair (high-contrast serif)', '"Playfair Display", Didot, Georgia, serif'],
        'montserrat' => ['Montserrat (wide sans)', 'Montserrat, "Helvetica Neue", Arial, sans-serif'],
        'greatvibes' => ['Great Vibes (flowing script)', '"Great Vibes", "Snell Roundhand", cursive'],
        'pinyon' => ['Pinyon (formal script)', '"Pinyon Script", "Snell Roundhand", cursive'],
        'kalam' => ['Kalam (handwritten)', 'Kalam, "Segoe Print", "Comic Sans MS", cursive'],
        'palatino' => ['Palatino (classic serif)', '"Palatino Linotype", Palatino, "Book Antiqua", "URW Palladio L", Georgia, serif'],
        'philosopher' => ['Philosopher (display serif)', 'Philosopher, "Trajan Pro", Georgia, serif'],
        'arimo' => ['Arimo (plain sans)', 'Arimo, "Helvetica Neue", Arial, sans-serif'],
        'dmsans' => ['DM Sans (modern sans)', '"DM Sans", "Segoe UI", Helvetica, Arial, sans-serif'],
        'opensans' => ['Open Sans (clean sans)', '"Open Sans", "Segoe UI", Helvetica, Arial, sans-serif'],
        'cabin' => ['Cabin (friendly sans)', 'Cabin, "Segoe UI", Helvetica, Arial, sans-serif'],
        'yanone' => ['Yanone Kaffeesatz (tall condensed)', '"Yanone Kaffeesatz", "Arial Narrow", sans-serif'],
        'worksans' => ['Work Sans (spaced sans)', '"Work Sans", "Segoe UI", Helvetica, Arial, sans-serif'],
        'overlock' => ['Overlock (soft sans)', 'Overlock, "Trebuchet MS", "Segoe UI", sans-serif'],
        'sourceserif' => ['Source Serif (book serif)', '"Source Serif 4", "Source Serif Pro", Georgia, serif'],
        'prompt' => ['Prompt (geometric sans)', 'Prompt, "Segoe UI", Helvetica, Arial, sans-serif'],
    ];

    /** Web fonts, loaded only when a design uses them. */
    public const WEB_FONTS = [
        'jakarta' => 'Plus+Jakarta+Sans:wght@400;600;700;800',
        'cormorant' => 'Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500',
        'playfair' => 'Playfair+Display:ital,wght@0,400;0,600;0,700;1,400',
        'montserrat' => 'Montserrat:wght@400;500;600;700',
        'greatvibes' => 'Great+Vibes',
        'pinyon' => 'Pinyon+Script',
        'kalam' => 'Kalam:wght@300;400;700',
        'overlock' => 'Overlock:ital,wght@0,400;0,700;1,400',
        'opensans' => 'Open+Sans:wght@300;400;600;700',
        'worksans' => 'Work+Sans:wght@400;500;600',
        'yanone' => 'Yanone+Kaffeesatz:wght@300;400;600;700',
        'cabin' => 'Cabin:wght@400;500;600',
        'philosopher' => 'Philosopher:wght@400;700',
        'arimo' => 'Arimo:wght@400;500;700',
        'dmsans' => 'DM+Sans:wght@400;500;700',
        'prompt' => 'Prompt:wght@300;400;500;600',
        'sourceserif' => 'Source+Serif+4:ital,opsz,wght@0,8..60,300;0,8..60,400;0,8..60,500;0,8..60,600;1,8..60,400',
    ];

    /** How the top of the menu is set out. */
    public const TITLE_STYLES = ['name' => 'Name and subtitle', 'script' => 'Big script word', 'stacked' => 'Small word over spaced capitals', 'spaced' => 'Spaced capitals',
        'swash' => 'Script word with a flourish', 'festive' => 'Capitals with a script word over', 'side' => 'Script word down the side'];

    /** What goes on the back. */
    public const BACKS = ['none' => 'Nothing (one side)', 'sections' => 'More of this menu: choose a side for each section', 'menu' => 'Another menu (e.g. drinks)', 'cover' => 'A back cover with your own words'];

    /**
     * The sides to print: [secs, menu, side, cover, last, word, word2, subtitle]. A word of null means the
     * design's own title; the back has its own big word and subtitle.
     */
    public static function pages(array $d, ?Menu $menu, Restaurant $r): array
    {
        $shown = fn ($m) => $m ? $m->sections->filter(fn ($s) => $s->items->filter(fn ($i) => $d['show_soldout'] || $i->available)->isNotEmpty())->values() : collect();
        $all = $shown($menu);
        $picked = $d['sections'] ? $all->filter(fn ($s) => in_array($s->id, array_map('intval', $d['sections']), true))->values() : $all;
        $page = fn ($secs, $m, $side, $cover = false, $word = null, $sub = null) => ['secs' => $secs, 'menu' => $m, 'side' => $side, 'cover' => $cover, 'last' => false, 'word' => $word, 'word2' => $word === null ? null : '', 'subtitle' => $sub];
        $back = $d['back'];
        if ($back === 'sections') {
            $place = fn ($s) => $d['place'][$s->id] ?? 'front';
            $pages = [$page($all->filter(fn ($s) => $place($s) === 'front')->values(), $menu, 'front'),
                $page($all->filter(fn ($s) => $place($s) === 'back')->values(), $menu, 'back', false, $d['back_word'], $d['back_sub'])];
        } elseif ($back === 'menu') {
            $other = $d['back_menu'] ? $r->menus()->with('sections.items')->find($d['back_menu']) : null;
            $pages = [$page($picked, $menu, 'front'), $page($shown($other), $other, 'back', false, $d['back_word'] !== '' ? $d['back_word'] : ($other?->name ?? ''), $d['back_sub'])];
        } elseif ($back === 'cover') {
            $pages = [$page($picked, $menu, 'front'), $page(collect(), null, 'back', true, $d['back_word'], $d['back_sub'])];
        } else {
            $pages = [$page($picked, $menu, 'front')];
        }
        $pages[count($pages) - 1]['last'] = true;
        return $pages;
    }

    /** Drawings on the page. */
    public const DECOS = ['none' => 'None', 'speckle' => 'Gold speckles', 'sprig' => 'Botanical sprig in the corner', 'leaf' => 'Small sprig above the title',
        'cutlery' => 'Cutlery at the bottom', 'festive' => 'Holly, berries and stars', 'tree' => 'Christmas tree down the side', 'leaves' => 'Sage leaves in the corners', 'image' => 'Your own picture'];

    /** Where your own picture sits to start with (then drag it anywhere). */
    public const ART_PLACES = ['tr' => 'Top right corner', 'tl' => 'Top left corner', 'br' => 'Bottom right corner', 'bl' => 'Bottom left corner', 'side' => 'Down the right side', 'top' => 'Across the top', 'full' => 'Faint, behind the whole page'];

    /** A business's own pictures for menus: menu-art/{id}/{content hash}.png|jpg|webp on the public disk. */
    public static function artFor(Restaurant $r): array
    {
        return collect(\Illuminate\Support\Facades\Storage::disk('public')->files('menu-art/' . $r->id))
            ->filter(fn ($f) => self::validArt($r, $f))->values()->all();
    }

    public static function validArt(Restaurant $r, ?string $path): bool
    {
        return $path !== null && (bool) preg_match('#^menu-art/' . $r->id . '/[a-f0-9]{40}\.(png|jpg|webp)$#', $path);
    }

    /** The Google Fonts address for the fonts a design uses. */
    public static function fontLink(array $keys): ?string
    {
        $fam = collect($keys)->unique()->map(fn ($k) => self::WEB_FONTS[$k] ?? null)->filter()->values();
        return $fam->isEmpty() ? null : 'https://fonts.googleapis.com/css2?family=' . $fam->implode('&family=') . '&display=swap';
    }

    /** The starting points. Every value can be changed afterwards. */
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
        'goldspeck' => ['name' => 'Gold speckle', 'blurb' => 'Script “the” over spaced capitals, gold flecks', 'head' => 'cormorant', 'body' => 'cormorant', 'display' => 'greatvibes', 'bg' => '#fcfbf8', 'ink' => '#1f1f1f', 'accent' => '#b38f4d', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'short', 'frame' => 'none', 'case' => 'wide', 'title_style' => 'stacked', 'word' => 'Menu', 'word2' => 'The', 'deco' => 'speckle', 'dishcase' => 'upper'],
        'scriptmenu' => ['name' => 'Script menu', 'blurb' => 'A big handwritten “Menu”, soft grey', 'head' => 'cormorant', 'body' => 'cormorant', 'display' => 'pinyon', 'bg' => '#f3f1ee', 'ink' => '#2a2a2a', 'accent' => '#2a2a2a', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'bullets', 'frame' => 'none', 'case' => 'wide', 'title_style' => 'script', 'word' => 'Menu', 'word2' => '', 'deco' => 'none', 'dishcase' => 'normal'],
        'calligraphy' => ['name' => 'Calligraphy', 'blurb' => 'Flourished script, black and white', 'head' => 'montserrat', 'body' => 'cormorant', 'display' => 'greatvibes', 'bg' => '#ffffff', 'ink' => '#141414', 'accent' => '#141414', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'none', 'frame' => 'none', 'case' => 'wide', 'title_style' => 'swash', 'word' => 'Menu', 'word2' => '', 'deco' => 'none', 'dishcase' => 'upper'],
        'christmas' => ['name' => 'Christmas', 'blurb' => 'Holly, berries and gold stars', 'head' => 'playfair', 'body' => 'cormorant', 'display' => 'greatvibes', 'bg' => '#fbfaf7', 'ink' => '#1c1c1c', 'accent' => '#b3262b', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'none', 'frame' => 'none', 'case' => 'wide', 'title_style' => 'festive', 'word' => 'Christmas', 'word2' => 'Menu', 'deco' => 'festive', 'dishcase' => 'normal'],
        'creamside' => ['name' => 'Cream, script down the side', 'blurb' => 'Tall script “Menu”, prices on the right', 'head' => 'montserrat', 'body' => 'montserrat', 'display' => 'pinyon', 'bg' => '#f7f0e5', 'ink' => '#3a3a3a', 'accent' => '#3a3a3a', 'columns' => 1, 'align' => 'left', 'price' => 'right', 'rule' => 'line', 'frame' => 'none', 'case' => 'upper', 'title_style' => 'side', 'word' => 'Menu', 'word2' => '', 'deco' => 'none', 'dishcase' => 'normal'],
        'sprig' => ['name' => 'Sprig', 'blurb' => 'Two columns, navy line-drawn branch', 'head' => 'montserrat', 'body' => 'montserrat', 'display' => 'greatvibes', 'bg' => '#efeae3', 'ink' => '#22284a', 'accent' => '#22284a', 'columns' => 2, 'align' => 'left', 'price' => 'after', 'rule' => 'short', 'frame' => 'none', 'case' => 'upper', 'title_style' => 'script', 'word' => 'Menu', 'word2' => '', 'deco' => 'sprig', 'dishcase' => 'normal'],
        'floral' => ['name' => 'Floral classic', 'blurb' => 'Spaced capitals, a small sprig, fine rules', 'head' => 'cormorant', 'body' => 'cormorant', 'display' => 'cormorant', 'bg' => '#ffffff', 'ink' => '#3b3b3b', 'accent' => '#8c8a63', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'line', 'frame' => 'none', 'case' => 'wide', 'title_style' => 'spaced', 'word' => 'Menu', 'word2' => '', 'deco' => 'leaf', 'dishcase' => 'upper'],
        'bluehand' => ['name' => 'Handwritten blue', 'blurb' => 'Blue ink, handwriting, cutlery', 'head' => 'kalam', 'body' => 'kalam', 'display' => 'greatvibes', 'bg' => '#fbf7ee', 'ink' => '#26489c', 'accent' => '#26489c', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'none', 'frame' => 'none', 'case' => 'normal', 'title_style' => 'script', 'word' => 'Menu', 'word2' => '', 'deco' => 'cutlery', 'dishcase' => 'normal'],
        'cursive' => ['name' => 'The menu', 'blurb' => 'Script “the” over spaced capitals, left', 'head' => 'montserrat', 'body' => 'montserrat', 'display' => 'pinyon', 'bg' => '#ffffff', 'ink' => '#141414', 'accent' => '#141414', 'columns' => 1, 'align' => 'left', 'price' => 'after', 'rule' => 'none', 'frame' => 'none', 'case' => 'wide', 'title_style' => 'stacked', 'word' => 'Menu', 'word2' => 'the', 'deco' => 'none', 'dishcase' => 'normal'],
        'redtree' => ['name' => 'Christmas tree', 'blurb' => 'Red ink, a line-drawn tree down the side', 'head' => 'cormorant', 'body' => 'cormorant', 'display' => 'greatvibes', 'bg' => '#ffffff', 'ink' => '#8e1b1b', 'accent' => '#8e1b1b', 'columns' => 1, 'align' => 'left', 'price' => 'after', 'rule' => 'line', 'frame' => 'none', 'case' => 'upper', 'title_style' => 'script', 'word' => 'Menu', 'word2' => '', 'deco' => 'tree', 'dishcase' => 'normal'],
        'sagebar' => ['name' => 'Sage leaves', 'blurb' => 'Script “the” over spaced capitals, sage corners', 'head' => 'montserrat', 'body' => 'cormorant', 'display' => 'pinyon', 'bg' => '#ffffff', 'ink' => '#2f302c', 'accent' => '#2f302c', 'columns' => 1, 'align' => 'center', 'price' => 'after', 'rule' => 'none', 'frame' => 'none', 'case' => 'wide', 'title_style' => 'stacked', 'word' => 'Menu', 'word2' => 'the', 'deco' => 'leaves', 'dishcase' => 'normal'],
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
        // Older templates: the plain name at the top, no drawings.
        $t += ['display' => $t['head'], 'title_style' => 'name', 'word' => '', 'word2' => '', 'deco' => 'none', 'dishcase' => 'normal'];
        $base = [
            'title' => $r->name, 'subtitle' => $menu?->name ?? 'Menu', 'intro' => '', 'footer' => collect([$r->address, $r->town, $r->phone])->filter()->implode(' · '),
            'paper' => 'A4', 'landscape' => false, 'size' => 100,
            'show_desc' => true, 'show_prices' => true, 'show_currency' => true, 'show_diet' => true, 'show_allergens' => false, 'show_kcal' => false, 'show_notice' => true, 'show_soldout' => false, 'fit' => true,
            'sections' => [], // empty = all
            // The back: nothing, more of this menu (each section placed front or back), another menu, or a cover page.
            'back' => 'none', 'place' => [], 'back_menu' => 0, 'back_word' => '', 'back_sub' => '', 'back_text' => '',
            // The drawing can be moved (mm) and resized (%), and the dishes given more or less of the page width (%; 0 = the design's own).
            'deco_x' => 0, 'deco_y' => 0, 'deco_size' => 100, 'room' => 0, 'art' => '', 'art_place' => 'tr',
        ] + $t;
        $d = array_merge($base, array_intersect_key($changes, $base));
        $d['columns'] = max(1, min(3, (int) $d['columns']));
        $d['size'] = max(70, min(140, (int) $d['size']));
        foreach (['bg', 'ink', 'accent'] as $c) {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', (string) $d[$c])) {
                $d[$c] = $t[$c];
            }
        }
        if (! isset(self::TITLE_STYLES[$d['title_style']])) {
            $d['title_style'] = $t['title_style'];
        }
        if (! isset(self::DECOS[$d['deco']])) {
            $d['deco'] = $t['deco'];
        }
        $d['dishcase'] = $d['dishcase'] === 'upper' ? 'upper' : 'normal';
        if (! isset(self::BACKS[$d['back']])) {
            $d['back'] = 'none';
        }
        $d['place'] = collect((array) $d['place'])->mapWithKeys(fn ($v, $k) => [(int) $k => in_array($v, ['front', 'back', 'off'], true) ? $v : 'front'])->all();
        $d['back_menu'] = (int) $d['back_menu'];
        $d['deco_x'] = max(-300, min(300, (int) $d['deco_x']));
        $d['deco_y'] = max(-400, min(400, (int) $d['deco_y']));
        $d['deco_size'] = max(30, min(200, (int) $d['deco_size']));
        if (! isset(self::ART_PLACES[$d['art_place']])) {
            $d['art_place'] = 'tr';
        }
        if ($d['deco'] === 'image' && ! (self::validArt($r, $d['art']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($d['art']))) {
            $d['art'] = '';
        }
        $d['room'] = (int) $d['room'] ? max(40, min(100, (int) $d['room'])) : ($d['deco'] === 'tree' || ($d['deco'] === 'image' && $d['art_place'] === 'side') ? 58 : 100);
        foreach (['head', 'body', 'display'] as $f) {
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
