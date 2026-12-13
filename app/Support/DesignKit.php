<?php

namespace App\Support;

use App\Models\Design;
use App\Models\MenuPrint;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;

/**
 * The Design section's catalogue: what can be designed, the starter templates for each,
 * and the blocks a restaurant can switch on, reorder and edit.
 */
class DesignKit
{
    public const KINDS = [
        'email' => ['name' => 'Guest emails', 'blurb' => 'The look of every email guests get: confirmations, reminders, thank-yous, vouchers and orders.', 'icon' => 'mail'],
        'booking' => ['name' => 'Booking page and widget', 'blurb' => 'Your booking page and the widget on your website.', 'icon' => 'calendar'],
        'voucher' => ['name' => 'Gift vouchers', 'blurb' => 'The voucher guests print or show, and the voucher in the gift email.', 'icon' => 'gift'],
        'qrcard' => ['name' => 'Table QR cards', 'blurb' => 'Cards for each table: scan to order, see the menu or book again.', 'icon' => 'grid'],
        'poster' => ['name' => 'Posters', 'blurb' => 'Window and counter posters with a QR code: book a table, gift vouchers, order to collect.', 'icon' => 'star'],
    ];

    /** Block types per kind. text = default wording (null = no wording to edit). fixed = can't be switched off. multi = can be added more than once. */
    public const BLOCKS = [
        'email' => [
            'logo' => ['label' => 'Logo'],
            'name' => ['label' => 'Restaurant name'],
            'photo' => ['label' => 'Photo banner'],
            'message' => ['label' => 'The message', 'fixed' => true, 'hint' => 'The email itself. Change its words in Emails & texts.'],
            'contact' => ['label' => 'Address and phone'],
            'website' => ['label' => 'Book again button'],
            'note' => ['label' => 'Your own text', 'text' => '', 'multi' => true],
        ],
        'booking' => [
            'photo' => ['label' => 'Photo'],
            'logo' => ['label' => 'Logo'],
            'name' => ['label' => 'Restaurant name'],
            'address' => ['label' => 'Address'],
            'intro' => ['label' => 'Welcome text', 'text' => ''],
            'links' => ['label' => 'Menu and voucher links'],
            'info' => ['label' => 'Allergies and access'],
            'form' => ['label' => 'Booking form', 'fixed' => true],
            'note' => ['label' => 'Your own text', 'text' => '', 'multi' => true],
        ],
        'voucher' => [
            'logo' => ['label' => 'Logo'],
            'photo' => ['label' => 'Photo'],
            'title' => ['label' => 'Title', 'text' => 'Gift voucher'],
            'value' => ['label' => 'Value', 'fixed' => true],
            'names' => ['label' => 'For and from'],
            'message' => ['label' => 'Personal message'],
            'code' => ['label' => 'Voucher code', 'fixed' => true],
            'qr' => ['label' => 'QR code'],
            'expiry' => ['label' => 'Valid until'],
            'terms' => ['label' => 'How to use it', 'text' => 'Book a table, then show this code when you pay. It can be used over more than one visit until the value runs out. It can’t be exchanged for cash.'],
            'contact' => ['label' => 'Address and phone'],
            'note' => ['label' => 'Your own text', 'text' => '', 'multi' => true],
        ],
        'qrcard' => [
            'logo' => ['label' => 'Logo'],
            'name' => ['label' => 'Restaurant name'],
            'table' => ['label' => 'Table name'],
            'qr' => ['label' => 'QR code', 'fixed' => true],
            'cta' => ['label' => 'Call to action', 'text' => ''],
            'note' => ['label' => 'Your own text (e.g. Wi-Fi)', 'text' => '', 'multi' => true],
        ],
        'poster' => [
            'logo' => ['label' => 'Logo'],
            'photo' => ['label' => 'Photo'],
            'headline' => ['label' => 'Headline', 'text' => ''],
            'text' => ['label' => 'Text', 'text' => ''],
            'qr' => ['label' => 'QR code'],
            'cta' => ['label' => 'Call to action', 'text' => ''],
            'address' => ['label' => 'Address and phone'],
            'note' => ['label' => 'Your own text', 'text' => '', 'multi' => true],
        ],
    ];

    /** Layout choices per kind. */
    public const LAYOUTS = [
        'email' => ['bar' => 'Coloured header', 'centred' => 'Centred, white header', 'boxed' => 'Framed card'],
        'booking' => ['band' => 'Coloured header', 'photo' => 'Photo header', 'clean' => 'Clean and white', 'split' => 'Photo beside (wide screens)', 'modern' => 'Modern (big photo, step by step)'],
        'voucher' => ['card' => 'Card', 'ticket' => 'Ticket', 'framed' => 'Double frame', 'bold' => 'Full colour', 'split' => 'Photo beside'],
        'qrcard' => ['card' => 'Card', 'tent' => 'Folded table tent', 'round' => 'Round sticker', 'slim' => 'Slim strip'],
        'poster' => ['stack' => 'Stacked', 'band' => 'Colour band', 'framed' => 'Framed', 'split' => 'Photo half'],
    ];

    public const PURPOSES = [
        'qrcard' => ['order' => 'Order from the table', 'menu' => 'See the menu', 'book' => 'Book your next visit'],
        'poster' => ['book' => 'Book a table', 'vouchers' => 'Gift vouchers', 'order' => 'Order to collect', 'menu' => 'Our menu', 'events' => 'Events', 'groups' => 'Parties and groups'],
    ];

    /** Default call to action and headline per purpose. */
    public const PURPOSE_WORDS = [
        'order' => ['Scan to order', 'Order from your phone', 'Scan the code, choose your food and drinks, and we’ll bring them over.'],
        'menu' => ['Scan for our menu', 'See what’s cooking', 'Our full menu, with allergens and dietary labels.'],
        'book' => ['Scan to book', 'Book your table', 'Book online in seconds, any time of day.'],
        'vouchers' => ['Scan to buy', 'Give the gift of a meal', 'Gift vouchers for any amount, sent by email or printed at home.'],
        'events' => ['Scan for events', 'What’s on', 'Tasting nights, live music and special menus.'],
        'groups' => ['Scan to enquire', 'Celebrating?', 'Birthdays, work dos and parties. Tell us what you need.'],
    ];

    public const PAPERS = ['A5' => 'A5', 'A4' => 'A4', 'A3' => 'A3'];
    public const CARD_SIZES = ['small' => 'Small (4 per A4 page)', 'large' => 'Large (2 per A4 page)'];

    /**
     * Starter templates. accent "brand" means the restaurant's own colour.
     * blocks: [type, on] in order; anything not listed is added, switched off.
     */
    public const TEMPLATES = [
        'email' => [
            'classic' => ['name' => 'Classic', 'blurb' => 'Your colour across the top', 'layout' => 'bar', 'bg' => '#faf6f2', 'panel' => '#ffffff', 'ink' => '#2b2f27', 'accent' => 'brand', 'head' => 'jakarta', 'body' => 'jakarta', 'radius' => 18, 'blocks' => ['logo', 'name', 'message']],
            'photo' => ['name' => 'Photo', 'blurb' => 'Your photo leads', 'layout' => 'bar', 'bg' => '#f4f1ec', 'panel' => '#ffffff', 'ink' => '#2b2f27', 'accent' => 'brand', 'head' => 'avenir', 'body' => 'avenir', 'radius' => 16, 'blocks' => ['photo', 'logo', 'name', 'message', 'contact', 'website']],
            'minimal' => ['name' => 'Minimal', 'blurb' => 'White, logo centred', 'layout' => 'centred', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#222222', 'accent' => 'brand', 'head' => 'avenir', 'body' => 'avenir', 'radius' => 0, 'blocks' => ['logo', 'name', 'message', 'contact']],
            'elegant' => ['name' => 'Elegant', 'blurb' => 'Serif type, gold accents', 'layout' => 'centred', 'bg' => '#f7f3ea', 'panel' => '#fffdf8', 'ink' => '#2a241c', 'accent' => '#9a8657', 'head' => 'didot', 'body' => 'georgia', 'radius' => 4, 'blocks' => ['logo', 'name', 'message', 'contact']],
            'bold' => ['name' => 'Bold', 'blurb' => 'Framed, strong colour', 'layout' => 'boxed', 'bg' => '#efece6', 'panel' => '#ffffff', 'ink' => '#111111', 'accent' => 'brand', 'head' => 'futura', 'body' => 'helvetica', 'radius' => 10, 'blocks' => ['name', 'message', 'website', 'contact']],
            'night' => ['name' => 'Night', 'blurb' => 'Dark and moody', 'layout' => 'centred', 'bg' => '#15181a', 'panel' => '#1f2326', 'ink' => '#f1efe9', 'accent' => '#d8b56a', 'head' => 'didot', 'body' => 'avenir', 'radius' => 12, 'blocks' => ['logo', 'name', 'photo', 'message', 'contact']],
        ],
        'booking' => [
            'classic' => ['name' => 'Classic', 'blurb' => 'Your colour across the top', 'layout' => 'band', 'bg' => '#f6f3ee', 'panel' => '#ffffff', 'ink' => '#2b2f27', 'accent' => 'brand', 'head' => 'jakarta', 'body' => 'jakarta', 'radius' => 22, 'blocks' => ['name', 'address', 'links', 'info', 'form']],
            'photo' => ['name' => 'Photo header', 'blurb' => 'Your photo behind your name', 'layout' => 'photo', 'bg' => '#f2efe9', 'panel' => '#ffffff', 'ink' => '#2b2f27', 'accent' => 'brand', 'head' => 'avenir', 'body' => 'avenir', 'radius' => 18, 'blocks' => ['photo', 'logo', 'name', 'address', 'links', 'info', 'form']],
            'clean' => ['name' => 'Clean', 'blurb' => 'White, colour only on buttons', 'layout' => 'clean', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#222222', 'accent' => 'brand', 'head' => 'avenir', 'body' => 'avenir', 'radius' => 12, 'blocks' => ['logo', 'name', 'address', 'intro', 'links', 'form', 'info']],
            'bistro' => ['name' => 'Bistro', 'blurb' => 'Cream and serif', 'layout' => 'clean', 'bg' => '#f5efe3', 'panel' => '#fffaf1', 'ink' => '#2d2620', 'accent' => '#8c2f2f', 'head' => 'didot', 'body' => 'georgia', 'radius' => 6, 'blocks' => ['logo', 'name', 'address', 'intro', 'links', 'info', 'form']],
            'modern' => ['name' => 'Modern', 'blurb' => 'Big photo, one step at a time, like a hotel site', 'layout' => 'modern', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#1f2420', 'accent' => 'brand', 'head' => 'jakarta', 'body' => 'jakarta', 'radius' => 18, 'blocks' => ['photo', 'logo', 'name', 'address', 'links', 'info', 'form']],
            'split' => ['name' => 'Split', 'blurb' => 'Big photo beside the form', 'layout' => 'split', 'bg' => '#f4f4f1', 'panel' => '#ffffff', 'ink' => '#1f2420', 'accent' => 'brand', 'head' => 'futura', 'body' => 'helvetica', 'radius' => 16, 'blocks' => ['photo', 'logo', 'name', 'address', 'intro', 'links', 'info', 'form']],
            'night' => ['name' => 'Night', 'blurb' => 'Dark background', 'layout' => 'band', 'bg' => '#15181a', 'panel' => '#ffffff', 'ink' => '#1f2420', 'accent' => '#c9a45c', 'head' => 'didot', 'body' => 'avenir', 'radius' => 14, 'blocks' => ['logo', 'name', 'address', 'links', 'info', 'form']],
        ],
        'voucher' => [
            'classic' => ['name' => 'Classic', 'blurb' => 'Clean card, your colour', 'layout' => 'card', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#2b2f27', 'accent' => 'brand', 'head' => 'helvetica', 'body' => 'helvetica', 'radius' => 16, 'blocks' => ['logo', 'title', 'value', 'names', 'message', 'code', 'expiry', 'terms', 'contact']],
            'ticket' => ['name' => 'Ticket', 'blurb' => 'Dashed edge, tear-off feel', 'layout' => 'ticket', 'bg' => '#fff8ee', 'panel' => '#fff8ee', 'ink' => '#3b2d20', 'accent' => '#c0583a', 'head' => 'typewriter', 'body' => 'georgia', 'radius' => 10, 'blocks' => ['title', 'value', 'names', 'code', 'qr', 'expiry', 'terms']],
            'elegant' => ['name' => 'Elegant', 'blurb' => 'Double frame, serif', 'layout' => 'framed', 'bg' => '#fbf7ee', 'panel' => '#fbf7ee', 'ink' => '#2a241c', 'accent' => '#9a8657', 'head' => 'script', 'body' => 'garamond', 'radius' => 0, 'blocks' => ['logo', 'title', 'value', 'names', 'message', 'code', 'expiry', 'terms']],
            'bold' => ['name' => 'Bold', 'blurb' => 'Full colour', 'layout' => 'bold', 'bg' => 'brand', 'panel' => 'brand', 'ink' => '#ffffff', 'accent' => '#ffffff', 'head' => 'futura', 'body' => 'helvetica', 'radius' => 20, 'blocks' => ['logo', 'title', 'value', 'names', 'code', 'qr', 'expiry', 'terms']],
            'photo' => ['name' => 'Photo', 'blurb' => 'Your photo beside the details', 'layout' => 'split', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#222222', 'accent' => 'brand', 'head' => 'avenir', 'body' => 'avenir', 'radius' => 14, 'blocks' => ['photo', 'logo', 'title', 'value', 'names', 'message', 'code', 'expiry', 'terms']],
            'botanical' => ['name' => 'Botanical', 'blurb' => 'Sage and cream', 'layout' => 'card', 'bg' => '#f4f6ef', 'panel' => '#f4f6ef', 'ink' => '#2f3a2c', 'accent' => '#5f6d52', 'head' => 'garamond', 'body' => 'avenir', 'radius' => 24, 'blocks' => ['logo', 'title', 'value', 'names', 'message', 'code', 'qr', 'expiry', 'terms']],
        ],
        'qrcard' => [
            'simple' => ['name' => 'Simple', 'blurb' => 'White card, big code', 'layout' => 'card', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#222222', 'accent' => 'brand', 'head' => 'helvetica', 'body' => 'helvetica', 'radius' => 14, 'blocks' => ['logo', 'name', 'table', 'qr', 'cta']],
            'tent' => ['name' => 'Table tent', 'blurb' => 'Fold in half, stands on the table', 'layout' => 'tent', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#222222', 'accent' => 'brand', 'head' => 'avenir', 'body' => 'avenir', 'radius' => 0, 'blocks' => ['name', 'table', 'qr', 'cta', 'note']],
            'colour' => ['name' => 'Colour', 'blurb' => 'Your colour, white code panel', 'layout' => 'card', 'bg' => 'brand', 'panel' => '#ffffff', 'ink' => '#ffffff', 'accent' => '#ffffff', 'head' => 'futura', 'body' => 'helvetica', 'radius' => 18, 'blocks' => ['name', 'qr', 'cta', 'table']],
            'sticker' => ['name' => 'Sticker', 'blurb' => 'Round, for the table top', 'layout' => 'round', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#222222', 'accent' => 'brand', 'head' => 'rounded', 'body' => 'rounded', 'radius' => 0, 'blocks' => ['cta', 'qr', 'table']],
            'kraft' => ['name' => 'Kraft', 'blurb' => 'Brown paper look', 'layout' => 'card', 'bg' => '#e9dcc4', 'panel' => '#e9dcc4', 'ink' => '#3b2d20', 'accent' => '#6b4b2a', 'head' => 'typewriter', 'body' => 'georgia', 'radius' => 6, 'blocks' => ['name', 'table', 'qr', 'cta', 'note']],
            'slim' => ['name' => 'Slim', 'blurb' => 'Long strip for a menu holder', 'layout' => 'slim', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#111111', 'accent' => 'brand', 'head' => 'futura', 'body' => 'helvetica', 'radius' => 8, 'blocks' => ['logo', 'name', 'qr', 'cta', 'table']],
        ],
        'poster' => [
            'photo' => ['name' => 'Photo', 'blurb' => 'Big photo, headline, code', 'layout' => 'stack', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#1f2420', 'accent' => 'brand', 'head' => 'futura', 'body' => 'avenir', 'radius' => 0, 'blocks' => ['photo', 'headline', 'text', 'qr', 'cta', 'address']],
            'band' => ['name' => 'Colour band', 'blurb' => 'Your colour behind the headline', 'layout' => 'band', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#1f2420', 'accent' => 'brand', 'head' => 'helvetica', 'body' => 'helvetica', 'radius' => 0, 'blocks' => ['logo', 'headline', 'text', 'qr', 'cta', 'address']],
            'bistro' => ['name' => 'Bistro', 'blurb' => 'Cream, framed, serif', 'layout' => 'framed', 'bg' => '#faf4e8', 'panel' => '#faf4e8', 'ink' => '#2d2620', 'accent' => '#8c2f2f', 'head' => 'didot', 'body' => 'garamond', 'radius' => 0, 'blocks' => ['logo', 'headline', 'text', 'qr', 'cta', 'address']],
            'chalk' => ['name' => 'Chalkboard', 'blurb' => 'Dark board, chalk lettering', 'layout' => 'framed', 'bg' => '#23272a', 'panel' => '#23272a', 'ink' => '#f3f1ea', 'accent' => '#f2d16b', 'head' => 'chalk', 'body' => 'chalk', 'radius' => 0, 'blocks' => ['headline', 'text', 'qr', 'cta', 'address']],
            'split' => ['name' => 'Split', 'blurb' => 'Photo on top half, words below', 'layout' => 'split', 'bg' => '#ffffff', 'panel' => '#ffffff', 'ink' => '#111111', 'accent' => 'brand', 'head' => 'avenir', 'body' => 'avenir', 'radius' => 0, 'blocks' => ['photo', 'logo', 'headline', 'text', 'qr', 'cta', 'address']],
            'bold' => ['name' => 'Bold', 'blurb' => 'All colour, huge headline', 'layout' => 'stack', 'bg' => 'brand', 'panel' => 'brand', 'ink' => '#ffffff', 'accent' => '#ffffff', 'head' => 'futura', 'body' => 'helvetica', 'radius' => 0, 'blocks' => ['logo', 'headline', 'text', 'qr', 'cta']],
        ],
    ];

    public static function fonts(): array
    {
        return MenuPrint::FONTS;
    }

    public static function font(string $key): string
    {
        return (MenuPrint::FONTS[$key] ?? MenuPrint::FONTS['helvetica'])[1];
    }

    public static function hex($v, string $fallback): string
    {
        return is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $fallback;
    }

    public static function brand(Restaurant $r): string
    {
        return self::hex($r->brand_colour, '#5f6d52');
    }

    /** Ink that reads on a colour. */
    public static function on(string $hex): string
    {
        return Restaurant::luminance($hex) > 0.45 ? '#1f2420' : '#ffffff';
    }

    public static function defaultTemplate(string $kind): string
    {
        return array_key_first(self::TEMPLATES[$kind]);
    }

    /** A template's style with "brand" replaced by the restaurant's colour. */
    public static function templateStyle(Restaurant $r, string $kind, string $template): array
    {
        $t = self::TEMPLATES[$kind][$template] ?? self::TEMPLATES[$kind][self::defaultTemplate($kind)];
        $s = array_intersect_key($t, array_flip(['layout', 'bg', 'panel', 'ink', 'accent', 'head', 'body', 'radius']));
        foreach (['bg', 'panel', 'ink', 'accent'] as $k) {
            if ($s[$k] === 'brand') {
                $s[$k] = self::brand($r);
            }
        }
        if ($t['ink'] === '#ffffff' && $t['bg'] === 'brand') {
            $s['ink'] = self::on($s['bg']);
            if ($t['accent'] === '#ffffff') {
                $s['accent'] = $s['ink'];
            }
        }
        if ($kind === 'booking' && in_array($template, ['classic', 'photo', 'split'], true)) {
            $s['ink'] = self::hex($r->setting('w_text'), $s['ink']);
        }
        if ($kind === 'qrcard') {
            $s += ['purpose' => 'order', 'size' => $template === 'tent' ? 'large' : 'small'];
        }
        if ($kind === 'poster') {
            $s += ['purpose' => 'book', 'paper' => 'A4'];
        }
        return $s;
    }

    public static function templateBlocks(string $kind, string $template): array
    {
        $t = self::TEMPLATES[$kind][$template] ?? self::TEMPLATES[$kind][self::defaultTemplate($kind)];
        $out = [];
        foreach ($t['blocks'] as $type) {
            $out[] = ['type' => $type, 'on' => true, 'text' => self::BLOCKS[$kind][$type]['text'] ?? null];
        }
        return self::normaliseBlocks($kind, $out);
    }

    /** Keep only known blocks, make sure every block type is there once (switched off if new), fixed ones on. */
    public static function normaliseBlocks(string $kind, array $blocks): array
    {
        $cat = self::BLOCKS[$kind];
        $out = [];
        $seen = [];
        $notes = 0;
        foreach ($blocks as $b) {
            $type = is_array($b) ? ($b['type'] ?? null) : null;
            if (! $type || ! isset($cat[$type])) {
                continue;
            }
            $multi = ! empty($cat[$type]['multi']);
            if (! $multi && isset($seen[$type])) {
                continue;
            }
            if ($multi && ++$notes > 6) {
                continue;
            }
            $seen[$type] = true;
            $text = array_key_exists('text', $cat[$type]) ? mb_substr(trim(strip_tags((string) ($b['text'] ?? ''))), 0, 600) : null;
            $out[] = ['type' => $type, 'on' => ! empty($cat[$type]['fixed']) || ! empty($b['on']), 'text' => $text];
        }
        foreach ($cat as $type => $def) {
            if (empty($def['multi']) && ! isset($seen[$type])) {
                $out[] = ['type' => $type, 'on' => ! empty($def['fixed']), 'text' => $def['text'] ?? null];
            }
        }
        return $out;
    }

    /** Clean a style from the editor against the template's defaults. */
    public static function normaliseStyle(Restaurant $r, string $kind, string $template, array $in): array
    {
        $base = self::templateStyle($r, $kind, $template);
        $s = $base;
        if (isset($in['layout'], self::LAYOUTS[$kind][$in['layout']])) {
            $s['layout'] = $in['layout'];
        }
        foreach (['bg', 'panel', 'ink', 'accent'] as $k) {
            $s[$k] = self::hex($in[$k] ?? null, $base[$k]);
        }
        foreach (['head', 'body'] as $k) {
            if (isset($in[$k], MenuPrint::FONTS[$in[$k]])) {
                $s[$k] = $in[$k];
            }
        }
        if (isset($in['radius']) && is_numeric($in['radius'])) {
            $s['radius'] = max(0, min(40, (int) $in['radius']));
        }
        if (isset($in['purpose'], self::PURPOSES[$kind][$in['purpose']])) {
            $s['purpose'] = $in['purpose'];
        }
        if ($kind === 'poster' && isset($in['paper'], self::PAPERS[$in['paper']])) {
            $s['paper'] = $in['paper'];
        }
        if ($kind === 'qrcard' && isset($in['size'], self::CARD_SIZES[$in['size']])) {
            $s['size'] = $in['size'];
        }
        return $s;
    }

    /** The saved design for a kind (poster: a given one), or the default. A preview can stand in for it. */
    public static function resolve(Restaurant $r, string $kind, ?Design $d = null): array
    {
        if (app()->bound('design.preview.' . $kind)) {
            return app('design.preview.' . $kind);
        }
        $d ??= $kind === 'poster' ? null : $r->designs()->where('kind', $kind)->first();
        $template = $d && isset(self::TEMPLATES[$kind][$d->template]) ? $d->template : self::defaultTemplate($kind);
        $style = $d ? self::normaliseStyle($r, $kind, $template, $d->style ?? []) : self::templateStyle($r, $kind, $template);
        $blocks = $d && $d->blocks ? self::normaliseBlocks($kind, $d->blocks) : self::templateBlocks($kind, $template);
        return self::finish($r, $kind, $template, $style, $blocks);
    }

    public static function finish(Restaurant $r, string $kind, string $template, array $style, array $blocks): array
    {
        $style['accentInk'] = self::on($style['accent']);
        $style['bgInk'] = self::on($style['bg']);
        $style['headFont'] = self::font($style['head']);
        $style['bodyFont'] = self::font($style['body']);
        $style['muted'] = self::mix($style['ink'], $style['panel'], 0.62);
        $style['line'] = self::mix($style['ink'], $style['panel'], 0.16);
        return ['kind' => $kind, 'template' => $template, 'style' => $style, 'blocks' => $blocks, 'logo' => self::logoUrl($r), 'photo' => self::photoUrl($r)];
    }

    /** Blend two colours: amount of $a over $b. */
    public static function mix(string $a, string $b, float $amount): string
    {
        $pa = array_map('hexdec', str_split(ltrim($a, '#'), 2));
        $pb = array_map('hexdec', str_split(ltrim($b, '#'), 2));
        $c = [];
        for ($i = 0; $i < 3; $i++) {
            $c[] = sprintf('%02x', (int) round($pa[$i] * $amount + $pb[$i] * (1 - $amount)));
        }
        return '#' . implode('', $c);
    }

    public static function on_(array $blocks, string $type): bool
    {
        foreach ($blocks as $b) {
            if ($b['type'] === $type) {
                return $b['on'];
            }
        }
        return false;
    }

    public static function logoUrl(Restaurant $r): ?string
    {
        $p = $r->setting('logo');
        return $p ? url(Storage::disk('public')->url($p)) : null;
    }

    public static function photoUrl(Restaurant $r): ?string
    {
        $p = $r->setting('photo');
        return $p ? url(Storage::disk('public')->url($p)) : null;
    }

    /** Where a QR code or poster points. */
    public static function purposeUrl(Restaurant $r, string $purpose): string
    {
        return match ($purpose) {
            'menu' => $r->menuUrl(),
            'vouchers' => route('public.vouchers', $r),
            'order' => route('public.order', $r),
            'events' => route('public.events', $r),
            'groups' => route('public.groups', $r),
            default => $r->publicUrl(),
        };
    }
}
