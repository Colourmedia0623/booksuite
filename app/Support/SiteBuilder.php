<?php

namespace App\Support;

use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;

/**
 * The Website module: a venue's own website, built from templates and sections, alongside its booking pages.
 * The draft is what staff edit; publishing copies it to the live site, served at the venue's
 * BookSuite address (name.booksuite.net) and, once its DNS points here, at its own domain.
 *
 * Settings: site_draft, site_live (arrays), site_on (published), site_domain, site_domain_ok (DNS checked), site_domain_at.
 */
class SiteBuilder
{
    /** Starter looks. accent "brand" means the venue's own colour. Solid colours only. */
    public const TEMPLATES = [
        'fresh' => ['name' => 'Fresh', 'blurb' => 'White and bright, your colour on buttons', 'bg' => '#ffffff', 'surface' => '#f4f5f1', 'ink' => '#1f2420', 'muted' => '#5d6459', 'accent' => 'brand', 'head' => 'jakarta', 'body' => 'jakarta', 'radius' => 16, 'hero' => 'split'],
        'bistro' => ['name' => 'Bistro', 'blurb' => 'Cream paper, serif type, claret', 'bg' => '#f6f0e6', 'surface' => '#fffaf2', 'ink' => '#2d2620', 'muted' => '#6b5f53', 'accent' => '#8c2f2f', 'head' => 'playfair', 'body' => 'georgia', 'radius' => 4, 'hero' => 'photo'],
        'night' => ['name' => 'Night', 'blurb' => 'Dark and moody, gold accents', 'bg' => '#141719', 'surface' => '#1e2225', 'ink' => '#f1efe9', 'muted' => '#b9b4aa', 'accent' => '#d0a85c', 'head' => 'cormorant', 'body' => 'montserrat', 'radius' => 2, 'hero' => 'photo'],
        'studio' => ['name' => 'Studio', 'blurb' => 'White and charcoal, spaced capitals, full-height photo', 'bg' => '#ffffff', 'surface' => '#ebebeb', 'ink' => '#333333', 'muted' => '#717171', 'accent' => '#333333', 'head' => 'opensans', 'body' => 'opensans', 'radius' => 0, 'hero' => 'photo', 'caps' => true],
        'atelier' => ['name' => 'Atelier', 'blurb' => 'White, display capitals, a side rail and round plates', 'bg' => '#ffffff', 'surface' => '#fbf9f9', 'ink' => '#1f1f1f', 'muted' => '#5d5d5d', 'accent' => '#1e1e1e', 'head' => 'philosopher', 'body' => 'arimo', 'radius' => 0, 'hero' => 'round', 'header' => 'side', 'upper' => true, 'watermark' => true, 'footer' => 'dark'],
        'patio' => ['name' => 'Patio', 'blurb' => 'Warm cream, elegant serif in title case, small capital lines with a rule, orange buttons', 'bg' => '#fcf7f3', 'surface' => '#f6ede6', 'ink' => '#1c1c1c', 'muted' => '#6b6560', 'accent' => '#d35a11', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'topbar' => true],
        'patiofine' => ['name' => 'Patio fine dining', 'blurb' => 'Black and gold, large serif capitals, centred, outlined buttons', 'bg' => '#101010', 'surface' => '#181818', 'ink' => '#f2eee6', 'muted' => '#a9a39a', 'accent' => '#c7a46a', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'caps' => true, 'dark' => true],
        'seafood' => ['name' => 'Seafood', 'blurb' => 'White and sea blue, navy serif capitals, a wave under the welcome', 'bg' => '#ffffff', 'surface' => '#f1f7fb', 'ink' => '#12385b', 'muted' => '#5a7188', 'accent' => '#12385b', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'caps' => true, 'edge' => 'wave'],
        'steakhouse' => ['name' => 'Steakhouse', 'blurb' => 'Near-black and copper, serif capitals, dark photo-and-words rows', 'bg' => '#0f0d0c', 'surface' => '#1a1715', 'ink' => '#eee7de', 'muted' => '#a89d90', 'accent' => '#b5834a', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'caps' => true, 'dark' => true],
        'teahouse' => ['name' => 'Tea room', 'blurb' => 'Deep green welcome, pale sage panels, gold script over serif capitals', 'bg' => '#ffffff', 'surface' => '#eef2e4', 'ink' => '#1f3a2c', 'muted' => '#5f6f62', 'accent' => '#c0913f', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'script', 'caps' => true, 'script' => true, 'hero_tint' => '#17382a'],
        'sushi' => ['name' => 'Japanese', 'blurb' => 'Black, orange and serif; calm and precise, with photo pairs', 'bg' => '#0d0d0d', 'surface' => '#161616', 'ink' => '#f1ede8', 'muted' => '#a39d96', 'accent' => '#e0561b', 'head' => 'playfair', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'dark' => true],
        'patisserie' => ['name' => 'Patisserie', 'blurb' => 'White with arched photos, brick-red serif capitals, gentle and light', 'bg' => '#ffffff', 'surface' => '#faf6f2', 'ink' => '#3a2520', 'muted' => '#7b6a64', 'accent' => '#9b3b2a', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'caps' => true, 'edge' => 'arch'],
        'pub' => ['name' => 'Bar & pub', 'blurb' => 'Dark wood tones, orange script welcome, serif headings', 'bg' => '#121010', 'surface' => '#1c1816', 'ink' => '#efe8e0', 'muted' => '#a99f95', 'accent' => '#e07b2e', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'script', 'dark' => true, 'script' => true],
        'coffee' => ['name' => 'Coffee house', 'blurb' => 'White with a curved welcome edge, gold script and serif capitals, a two-column menu', 'bg' => '#ffffff', 'surface' => '#fbf8f4', 'ink' => '#2a2521', 'muted' => '#766d66', 'accent' => '#b98a4e', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'script', 'caps' => true, 'script' => true, 'edge' => 'curve'],
        'pizzeria' => ['name' => 'Bistro & pizza', 'blurb' => 'Black with gold, centred capitals between little dots, big round dish photos', 'bg' => '#0c0c0c', 'surface' => '#151515', 'ink' => '#f3efe7', 'muted' => '#a59f96', 'accent' => '#d4a655', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'dots', 'caps' => true, 'dark' => true],
        'casual' => ['name' => 'Casual café', 'blurb' => 'Bright and friendly: a script welcome at the left, a booking card over the photo, orange buttons', 'bg' => '#ffffff', 'surface' => '#fbf6f1', 'ink' => '#1f1f1f', 'muted' => '#6a6560', 'accent' => '#dd5b0e', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'script', 'script' => true, 'hero_left' => true],
        'elegant' => ['name' => 'Elegant restaurant', 'blurb' => 'Ivory and gold, fine serif capitals between thin rules, quiet and formal', 'bg' => '#fbf9f5', 'surface' => '#f3efe7', 'ink' => '#23201c', 'muted' => '#77706a', 'accent' => '#a88a57', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'caps' => true],
        'pottery' => ['name' => 'Maker’s shop', 'blurb' => 'Clean and white: a photo welcome with the words at the left, a row of shop categories, products on soft grey tiles, and classes to book', 'bg' => '#ffffff', 'surface' => '#f3f2f0', 'ink' => '#1b1b1b', 'muted' => '#6d6b68', 'accent' => '#a4563a', 'head' => 'jakarta', 'body' => 'jakarta', 'radius' => 0, 'btn_radius' => 4, 'hero' => 'photo'],
        'summit' => ['name' => 'Conference & events', 'blurb' => 'Deep aubergine with pink and sky blue, bold serif headings with a colour block, events, rooms to hire, a schedule, a countdown and tickets', 'bg' => '#1d1024', 'surface' => '#27162f', 'ink' => '#ffffff', 'muted' => '#c8bcd1', 'accent' => '#e04ad3', 'head' => 'playfair', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'dark' => true],
        'velvet' => ['name' => 'Velvet', 'blurb' => 'White and ivory with olive and gold, fine serif, an arched card of opening times over the welcome photo', 'bg' => '#ffffff', 'surface' => '#f6f3ec', 'ink' => '#1b1a17', 'muted' => '#6f6a61', 'accent' => '#9b8655', 'head' => 'didot', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'edge' => 'arch', 'arm' => 1],
        'noir' => ['name' => 'Noir', 'blurb' => 'Dark and warm: the photo on one half, the welcome on the other, an arched olive card with your number', 'bg' => '#141412', 'surface' => '#1d1c19', 'ink' => '#f0ebe2', 'muted' => '#a59e92', 'accent' => '#bba26f', 'head' => 'didot', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'dark' => true, 'edge' => 'arch', 'arm' => 2],
        'archway' => ['name' => 'Archway', 'blurb' => 'Near-black with three arches: opening times, the welcome photo and your address', 'bg' => '#111110', 'surface' => '#1a1917', 'ink' => '#efe9df', 'muted' => '#a39c90', 'accent' => '#d6c49d', 'head' => 'didot', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true, 'patio' => 'lines', 'dark' => true, 'edge' => 'arch', 'arm' => 3],
        'gallery' => ['name' => 'Gallery', 'blurb' => 'Soft cream, the welcome photo framed like a picture, arched photos and quiet serif headings', 'bg' => '#f8f5ef', 'surface' => '#efe9df', 'ink' => '#1d1b18', 'muted' => '#716a60', 'accent' => '#9c8656', 'head' => 'didot', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'tall' => true, 'patio' => 'lines', 'edge' => 'arch', 'arm' => 4],
        'grand' => ['name' => 'Fine dining', 'blurb' => 'Light and elegant: big capital serif headings between fine lines, a slanted edge under the welcome, a navy panel over a photo', 'bg' => '#ffffff', 'surface' => '#f7f6f3', 'ink' => '#1f2430', 'muted' => '#6a6d75', 'accent' => '#b39b6a', 'head' => 'cormorant', 'body' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true],
        'classic' => ['name' => 'Dining room', 'blurb' => 'Navy and gold: a white menu bar, gold script over bold capitals, photo bands and white cards over photos', 'bg' => '#ffffff', 'surface' => '#f6f6f4', 'ink' => '#1d2d44', 'muted' => '#667085', 'accent' => '#c59d5f', 'head' => 'montserrat', 'body' => 'opensans', 'radius' => 0, 'btn_radius' => 4, 'hero' => 'photo', 'topbar' => true, 'script' => true, 'tall' => true],
        'brasserie' => ['name' => 'Brasserie', 'blurb' => 'A dark photo welcome under a boxed white menu bar, gold italic lines, bold serif headings and dark bands', 'bg' => '#ffffff', 'surface' => '#f7f5f2', 'ink' => '#1b1b1b', 'muted' => '#6e6e6e', 'accent' => '#c19d60', 'head' => 'playfair', 'body' => 'opensans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'topbar' => true, 'footer' => 'dark', 'tall' => true],
        'country' => ['name' => 'Country house', 'blurb' => 'A full-screen welcome, then white photo-and-words cards on soft grey, bold serif and green buttons', 'bg' => '#ffffff', 'surface' => '#f4f4f4', 'ink' => '#222222', 'muted' => '#8a8a8a', 'accent' => '#1f7a4d', 'head' => 'playfair', 'body' => 'opensans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'tall' => true],
        'suite' => ['name' => 'Hotel / Guest House / B&B', 'blurb' => 'Soft serif over full-screen photos, sand panels', 'bg' => '#ffffff', 'surface' => '#f7f4f0', 'ink' => '#000000', 'muted' => '#5d5d5d', 'accent' => '#000000', 'head' => 'cormorant', 'body' => 'dmsans', 'radius' => 0, 'hero' => 'photo', 'header' => 'overlay', 'panel' => '#e6e0d9', 'tall' => true],
        'salon' => ['name' => 'Salon', 'blurb' => 'Blush and ivory, soft serif, script touches, coral outlines', 'bg' => '#fbf8f6', 'surface' => '#f6ece7', 'ink' => '#2f2724', 'muted' => '#6f625d', 'accent' => '#c96f4f', 'head' => 'cormorant', 'body' => 'dmsans', 'radius' => 0, 'hero' => 'photo', 'script' => true, 'btn_radius' => 0, 'panel' => '#efe1da', 'tall' => true],
        'cottage' => ['name' => 'Cottage', 'blurb' => 'White and forest green, book serif type, big faint words, icon rows', 'bg' => '#ffffff', 'surface' => '#f8f7f5', 'ink' => '#111111', 'muted' => '#555555', 'accent' => '#345e41', 'head' => 'sourceserif', 'body' => 'sourceserif', 'ui' => 'montserrat', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'tall' => true],
        'home' => ['name' => 'Holiday home', 'blurb' => 'One place to stay: the home page is the house, with its photos, calendar and booking', 'bg' => '#ffffff', 'surface' => '#f8f7f5', 'ink' => '#111111', 'muted' => '#555555', 'accent' => '#345e41', 'head' => 'prompt', 'body' => 'prompt', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'tall' => true],
        'wellness' => ['name' => 'Wellness', 'blurb' => 'Beauty and spa: soft blue and blush, fine serif, spaced capitals, offset photo blocks', 'bg' => '#ffffff', 'surface' => '#f6f7f7', 'ink' => '#405861', 'muted' => '#7b8285', 'accent' => '#4f8199', 'head' => 'cormorant', 'body' => 'opensans', 'ui' => 'worksans', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'panel' => '#f4e4dd', 'tint' => '#dcecf3', 'tall' => true],
        'bakery' => ['name' => 'Bakery & café', 'blurb' => 'Warm tan and white, bold serif, zigzag edges and line-drawn cakes; a shop, a café to book and gift vouchers', 'bg' => '#ffffff', 'surface' => '#f8f8f8', 'ink' => '#262626', 'muted' => '#7e7e7e', 'accent' => '#c19b77', 'head' => 'cormorant', 'body' => 'cabin', 'radius' => 0, 'btn_radius' => 0, 'hero' => 'photo', 'tall' => true, 'topbar' => true],
        'takeaway' => ['name' => 'Takeaway', 'blurb' => 'Order online: red header with food icons, tall condensed type, dish cards that add straight to the basket', 'bg' => '#ffffff', 'surface' => '#f3eee4', 'ink' => '#2d2b2d', 'muted' => '#666666', 'accent' => '#c00a27', 'head' => 'yanone', 'body' => 'opensans', 'radius' => 0, 'btn_radius' => 999, 'hero' => 'photo', 'footer' => 'dark', 'go' => '#6ea42f'],
        'bold' => ['name' => 'Bold', 'blurb' => 'Your colour, big type', 'bg' => '#ffffff', 'surface' => '#f2f2ef', 'ink' => '#111111', 'muted' => '#555555', 'accent' => 'brand', 'head' => 'montserrat', 'body' => 'helvetica', 'radius' => 0, 'hero' => 'band'],
    ];

    public const HEROES = ['photo' => 'Photo behind the words', 'split' => 'Photo beside the words', 'centred' => 'Centred, photo below', 'band' => 'Colour band', 'round' => 'Words beside round photos'];

    /** Section types. fields: what can be edited. needs: a feature the venue must have. */
    public const SECTIONS = [
        'hero' => ['label' => 'Big welcome', 'fields' => ['kicker', 'heading', 'text', 'photo', 'photos', 'video', 'buttons'], 'icon' => 'star'],
        'about' => ['label' => 'About us', 'fields' => ['kicker', 'heading', 'text', 'photo', 'side'], 'icon' => 'heart'],
        'text' => ['label' => 'Text', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'type'],
        'menu' => ['label' => 'Menu highlights', 'fields' => ['kicker', 'heading', 'text', 'count', 'photos'], 'icon' => 'utensils'],
        'fullmenu' => ['label' => 'Full menu', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'utensils'],
        'timetable' => ['label' => 'Times and services', 'fields' => ['heading', 'text', 'items'], 'icon' => 'clock'],
        'gallery' => ['label' => 'Photo gallery', 'fields' => ['kicker', 'heading', 'photos', 'layout'], 'icon' => 'image'],
        'pair' => ['label' => 'Photos side by side', 'fields' => ['photos'], 'icon' => 'image'],
        'feature' => ['label' => 'Photo and words on a band', 'fields' => ['kicker', 'heading', 'text', 'photo', 'side', 'label', 'link'], 'icon' => 'star'],
        'sign' => ['label' => 'Signature', 'fields' => ['kicker', 'heading', 'photo'], 'icon' => 'type'],
        'features' => ['label' => 'Highlights', 'fields' => ['kicker', 'heading', 'items'], 'icon' => 'leaf'],
        'tabs' => ['label' => 'Tabbed specials', 'fields' => ['heading', 'items'], 'icon' => 'list'],
        'cards' => ['label' => 'Cards', 'fields' => ['kicker', 'heading', 'text', 'items', 'style'], 'icon' => 'grid'],
        'quotes' => ['label' => 'Guest words', 'fields' => ['heading', 'photo', 'items', 'style'], 'icon' => 'msg'],
        'hours' => ['label' => 'Opening times', 'fields' => ['heading', 'lines', 'photo'], 'icon' => 'clock'],
        'contact' => ['label' => 'Find us', 'fields' => ['heading', 'text', 'map', 'photo'], 'icon' => 'compass'],
        'form' => ['label' => 'Message form', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'mail'],
        'groups' => ['label' => 'Group and party enquiry', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'users'],
        'rooms' => ['label' => 'Rooms', 'fields' => ['kicker', 'heading', 'text', 'count'], 'icon' => 'bed', 'needs' => 'stays'],
        'shopgrid' => ['label' => 'The shop', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'bag', 'needs' => 'shop'],
        'products' => ['label' => 'Products from the shop', 'fields' => ['kicker', 'heading', 'text', 'count'], 'icon' => 'bag', 'needs' => 'shop'],
        'packages' => ['label' => 'Packages', 'fields' => ['kicker', 'heading', 'text', 'count'], 'icon' => 'gift', 'needs' => 'packages'],
        'spa' => ['label' => 'Spa and leisure', 'fields' => ['kicker', 'heading', 'text', 'count'], 'icon' => 'heart', 'needs' => 'leisure'],
        'ordercats' => ['label' => 'Menu icons (each part of the order menu)', 'fields' => [], 'icon' => 'bag', 'needs' => 'ordering'],
        'dishes' => ['label' => 'Dishes to add to the basket', 'fields' => ['kicker', 'heading', 'text', 'count', 'style'], 'icon' => 'bag', 'needs' => 'ordering'],
        'spapackages' => ['label' => 'Treatment packages (price cards)', 'fields' => ['kicker', 'heading', 'text', 'count'], 'icon' => 'gift', 'needs' => 'leisure'],
        'booking' => ['label' => 'Book a table', 'fields' => ['kicker', 'heading', 'text', 'photo', 'style'], 'icon' => 'calendar', 'needs' => 'tables'],
        'stay' => ['label' => 'Book a stay', 'fields' => ['kicker', 'heading', 'text', 'style'], 'icon' => 'bed', 'needs' => 'stays'],
        'events' => ['label' => 'What’s on', 'fields' => ['heading', 'text'], 'icon' => 'timeline', 'needs' => 'events'],
        'order' => ['label' => 'Order online', 'fields' => ['kicker', 'heading', 'text', 'style'], 'icon' => 'bag', 'needs' => 'ordering'],
        'vouchers' => ['label' => 'Gift vouchers', 'fields' => ['kicker', 'heading', 'text', 'style', 'video'], 'icon' => 'gift', 'needs' => 'vouchers'],
        'icons' => ['label' => 'Icon row', 'fields' => ['kicker', 'heading', 'text', 'items'], 'icon' => 'grid'],
        'tiles' => ['label' => 'Photo tiles to places', 'fields' => ['kicker', 'heading', 'items'], 'icon' => 'grid', 'needs' => 'stays'],
        'availability' => ['label' => 'Wedding date calendar (free and booked days)', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'calendar', 'needs' => 'occasions'],
        'collections' => ['label' => 'Popular collections', 'fields' => ['heading', 'text', 'items'], 'icon' => 'grid', 'needs' => 'stays'],
        'destinations' => ['label' => 'Destinations', 'fields' => ['kicker', 'heading', 'items'], 'icon' => 'compass', 'needs' => 'stays'],
        'property' => ['label' => 'The place: photos, calendar and booking', 'fields' => [], 'icon' => 'bed'],
        'spaces' => ['label' => 'Function rooms (how many each holds, and hire prices)', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'users', 'needs' => 'functions'],
        'schedule' => ['label' => 'Event schedule (a tab for each day)', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'calendar', 'needs' => 'events'],
        'countdown' => ['label' => 'Countdown to the next event', 'fields' => ['kicker', 'heading', 'photo'], 'icon' => 'clock', 'needs' => 'events'],
        'tickets' => ['label' => 'Tickets (a price card for each coming event)', 'fields' => ['kicker', 'heading', 'text', 'photo'], 'icon' => 'gift', 'needs' => 'events'],
        'shopcats' => ['label' => 'Shop categories (a tile for each collection)', 'fields' => ['kicker', 'heading'], 'icon' => 'bag', 'needs' => 'shop'],
        'faq' => ['label' => 'Questions and answers', 'fields' => ['kicker', 'heading', 'text', 'items'], 'icon' => 'list'],
        'newsletter' => ['label' => 'Newsletter sign-up', 'fields' => ['kicker', 'heading', 'text'], 'icon' => 'mail'],
        'cta' => ['label' => 'Button banner', 'fields' => ['kicker', 'heading', 'text', 'label', 'link', 'photo', 'video'], 'icon' => 'flag'],
    ];

    /** What each item of a list section holds. */
    public const ITEMS = [
        'features' => ['icon', 'photo', 'title', 'text'],
        'icons' => ['icon', 'title'],
        'tiles' => ['photo', 'title', 'filter'],
        'destinations' => ['title', 'text', 'photo'],
        'collections' => ['photo', 'title', 'filter'],
        'tabs' => ['title', 'text', 'photo'],
        'cards' => ['photo', 'title', 'text', 'link'],
        'quotes' => ['text', 'title', 'photo'],
        'timetable' => ['title', 'text'],
        'faq' => ['title', 'text'],
    ];

    /** What a place to stay is called: its kind ("cottage", "lodges"), or for the business as a whole ("room", "property"). */
    public const KIND_WORDS = ['room' => ['room', 'rooms'], 'apartment' => ['apartment', 'apartments'], 'cottage' => ['cottage', 'cottages'], 'house' => ['house', 'houses'], 'lodge' => ['lodge', 'lodges'],
        'caravan' => ['caravan', 'caravans'], 'pod' => ['pod', 'pods'], 'tent' => ['glamping tent', 'glamping tents'], 'pitch' => ['pitch', 'pitches'], 'dorm' => ['bunkhouse', 'bunkhouses']];

    public static function kindWord(?string $kind, bool $many = false): string
    {
        return __((self::KIND_WORDS[$kind ?? ''] ?? ['property', 'properties'])[$many ? 1 : 0]);
    }

    /** For the business: rooms for a hotel, the one kind when there is one, otherwise "property". */
    public static function unitWord(Restaurant $r, bool $many = false): string
    {
        $kinds = self::stayTypes($r)->pluck('kind')->unique()->values()->all();
        return count($kinds) === 1 ? self::kindWord($kinds[0], $many) : ($r->takesTables() && in_array('room', $kinds, true) ? self::kindWord('room', $many) : __($many ? 'properties' : 'property'));
    }

    /** What a photo tile can open the places page with: "dogs", "k:<kind>" or "f:<facility>" => name. */
    public static function stayFilters(?Restaurant $r = null): array
    {
        $out = ['dogs' => 'Dogs welcome'];
        // The business's own areas: "a:South Lakes" opens the places in that area.
        if ($r && self::has($r, 'stays')) {
            foreach (self::stayTypes($r)->pluck('area')->map(fn ($a) => trim((string) $a))->filter()->unique()->sort() as $a) { $out['a:' . $a] = $a; }
        }
        foreach (\App\Models\StayType::GROUPS as $k => $v) { $out['k:' . $k] = $v; }
        foreach (\App\Models\StayType::FACILITY_GROUPS as $list) { foreach ($list as $k => $v) { $out['f:' . $k] = $v; } }
        return $out;
    }

    public static function cleanFilter(string $v): string
    {
        if (str_starts_with($v, 'a:')) {
            $a = mb_substr(trim(strip_tags(substr($v, 2))), 0, 80);
            return $a !== '' ? 'a:' . $a : '';
        }
        return isset(self::stayFilters()[$v]) ? $v : '';
    }

    /** How many places to stay a filter opens. */
    public static function filterCount(Restaurant $r, string $v): int
    {
        $q = self::filterQuery($v);
        return self::stayTypes($r)->get()->filter(fn ($t) => isset($q['dogs']) ? $t->pets : (isset($q['area']) ? mb_strtolower(trim((string) $t->area)) === mb_strtolower($q['area']) : (isset($q['k']) ? in_array($t->kind, $q['k'], true) : (isset($q['f']) ? ! array_diff($q['f'], (array) $t->amenities) : true))))->count();
    }

    /** A filter as the places page's query. */
    public static function filterQuery(string $v): array
    {
        return match (true) { $v === 'dogs' => ['dogs' => 1], str_starts_with($v, 'k:') => ['k' => [substr($v, 2)]], str_starts_with($v, 'f:') => ['f' => [substr($v, 2)]], str_starts_with($v, 'a:') => ['area' => substr($v, 2)], default => [] };
    }

    /**
     * The areas the places to stay are in, for the destinations tabs and the menu's drop-down: each with its towns
     * (and how many places), a photo and a few words (from a Destinations section on the site, when there is one).
     */
    public static function destinations(Restaurant $r, array $site = []): array
    {
        if (! self::has($r, 'stays')) { return []; }
        $own = [];
        foreach ((array) ($site['pages'] ?? []) as $pg) { foreach ((array) ($pg['sections'] ?? []) as $sec) { if (($sec['type'] ?? '') === 'destinations') { foreach ((array) ($sec['items'] ?? []) as $it) { $own[mb_strtolower(trim((string) ($it['title'] ?? '')))] = $it; } } } }
        $out = [];
        foreach (self::stayTypes($r)->get()->filter(fn ($t) => trim((string) $t->area) !== '')->groupBy(fn ($t) => trim((string) $t->area)) as $area => $list) {
            $it = $own[mb_strtolower($area)] ?? [];
            $out[] = ['area' => $area, 'count' => $list->count(), 'text' => (string) ($it['text'] ?? ''),
                'photo' => ($it['photo'] ?? '') ?: (string) ($list->first(fn ($t) => ! empty($t->photos))?->photos[0] ?? ''),
                'towns' => $list->filter(fn ($t) => trim((string) $t->town) !== '')->groupBy(fn ($t) => trim((string) $t->town))->map->count()->sortKeys()->all()];
        }
        return count($out) > 1 ? $out : [];
    }

    /** Holidays through the year, each with the next dates it falls on (UK school holidays, roughly), for the menu's drop-down. */
    public static function holidayBreaks(Restaurant $r): array
    {
        $today = $r->wallNow()->startOfDay();
        $mon = fn ($d) => $d->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        $fri = fn ($d) => $d->dayOfWeek === 5 ? $d : $d->next(\Carbon\CarbonInterface::FRIDAY);
        $easter = function (int $y) { $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3); $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451); $mo = intdiv($h + $l - 7 * $m + 114, 31); $dy = (($h + $l - 7 * $m + 114) % 31) + 1; return \Carbon\CarbonImmutable::create($y, $mo, $dy); };
        $list = [
            ['Christmas and New Year', fn ($y) => [\Carbon\CarbonImmutable::create($y, 12, 23), 7]],
            ['Winter breaks', fn ($y) => [$mon(\Carbon\CarbonImmutable::create($y, 1, 12)), 4]],
            ['February half-term', fn ($y) => [$mon(\Carbon\CarbonImmutable::create($y, 2, 16)), 7]],
            ['Spring breaks', fn ($y) => [$mon(\Carbon\CarbonImmutable::create($y, 3, 9)), 4]],
            ['Easter holidays', fn ($y) => [$easter($y)->subDays(2), 7]],
            ['Spring bank holiday weekend', fn ($y) => [\Carbon\CarbonImmutable::create($y, 5, 31)->modify('last monday of may ' . $y)->subDays(3), 3]],
            ['May half-term', fn ($y) => [\Carbon\CarbonImmutable::create($y, 5, 1)->modify('last monday of may ' . $y), 7]],
            ['Summer breaks', fn ($y) => [$mon(\Carbon\CarbonImmutable::create($y, 6, 14)), 4]],
            ['Summer holidays', fn ($y) => [$fri(\Carbon\CarbonImmutable::create($y, 7, 24)), 7]],
            ['Autumn breaks', fn ($y) => [$mon(\Carbon\CarbonImmutable::create($y, 9, 21)), 4]],
            ['October half-term', fn ($y) => [\Carbon\CarbonImmutable::create($y, 10, 1)->modify('last monday of october ' . $y), 7]],
        ];
        $out = [];
        foreach ($list as [$name, $when]) {
            [$d, $n] = $when((int) $today->year);
            if ($d->lt($today)) { [$d, $n] = $when((int) $today->year + 1); }
            $out[] = ['name' => $name, 'arrival' => $d->format('Y-m-d'), 'nights' => $n, 'when' => $d->translatedFormat('j M Y')];
        }
        usort($out, fn ($a, $b) => strcmp($a['arrival'], $b['arrival']));
        return $out;
    }

    /** The "Let your cottage" page: for owners thinking of letting their place with the agency. */
    public static function ownersPage(Restaurant $r): array
    {
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $pics = array_column(self::library($r), 'path');
        $pic = fn (int $i) => $pics ? $pics[$i % count($pics)] : '';
        return [
            $sec('hero', ['kicker' => __('For owners'), 'heading' => __('Let your cottage with us'), 'text' => __('Local, friendly and on your side. More bookings, less to do, and a team who know your place.'), 'photo' => (string) ($r->setting('owners_photo') ?: (self::scenery($r)[5] ?? $pic(4))), 'photos' => [], 'video' => '', 'buttons' => ['contact']]),
            $sec('icons', ['kicker' => __('Why us'), 'heading' => __('Why owners choose us'), 'text' => __('Thinking of letting your cottage, or not happy with the bookings you get now? Here’s what you can expect.'), 'items' => [
                ['icon' => 'star', 'title' => __('Fair commission'), 'text' => '', 'photo' => '', 'link' => '', 'filter' => ''],
                ['icon' => 'key', 'title' => __('Fully managed, or not'), 'text' => '', 'photo' => '', 'link' => '', 'filter' => ''],
                ['icon' => 'cottage', 'title' => __('Book your own stays'), 'text' => '', 'photo' => '', 'link' => '', 'filter' => ''],
                ['icon' => 'pin', 'title' => __('A local team'), 'text' => '', 'photo' => '', 'link' => '', 'filter' => ''],
                ['icon' => 'sun', 'title' => __('Help with pricing'), 'text' => '', 'photo' => '', 'link' => '', 'filter' => ''],
            ]]),
            $sec('features', ['kicker' => __('How it works'), 'heading' => __('From first chat to first booking'), 'items' => [
                ['icon' => 'coffee', 'title' => __('1. A chat or a visit'), 'text' => __('We come and see your place, or talk it through on the phone. No pressure.'), 'photo' => '', 'link' => '', 'filter' => ''],
                ['icon' => 'star', 'title' => __('2. Pricing and income'), 'text' => __('We suggest prices through the year and what you could earn.'), 'photo' => '', 'link' => '', 'filter' => ''],
                ['icon' => 'sun', 'title' => __('3. Photos and words'), 'text' => __('We arrange photos and write a description that shows it at its best.'), 'photo' => '', 'link' => '', 'filter' => ''],
                ['icon' => 'key', 'title' => __('4. Live and booking'), 'text' => __('Your place goes live with online booking, and the first bookings follow.'), 'photo' => '', 'link' => '', 'filter' => ''],
            ]]),
            $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'cards', 'items' => [
                ['title' => __('Owner name'), 'text' => __('Paste a few words an owner wrote about letting with you.'), 'photo' => '', 'link' => '', 'filter' => ''],
                ['title' => __('Owner name'), 'text' => __('Another owner’s words, with their permission.'), 'photo' => '', 'link' => '', 'filter' => ''],
                ['title' => __('Owner name'), 'text' => __('And one more: what made the difference for them.'), 'photo' => '', 'link' => '', 'filter' => ''],
            ]]),
            $sec('about', ['kicker' => __('About us'), 'heading' => __('Who we are'), 'text' => __('Tell owners about the team: how long you’ve been letting cottages, where you’re from, and how you look after their homes and their guests.'), 'photo' => self::scenery($r)[5] ?? $pic(6), 'side' => 'bg']),
            $sec('form', ['kicker' => __('Get in touch'), 'heading' => __('Let’s start the conversation'), 'text' => __('Tell us a little about your place and we’ll be in touch for a no-pressure chat. Or ask for our owners’ pack.')]),
        ];
    }

    /** Line drawings for icon rows and highlights: key => [name, the drawing (24 × 24)]. Drawn for BookSuite. */
    public const ICONS = [
        'cottage' => ['Cottage', '<path d="M3 11l9-7 9 7M5 9.5V20h14V9.5M10 20v-5h4v5M16 6V3.5h2v4"/>'],
        'house' => ['House', '<path d="M3 12l9-8 9 8M5 10v10h14V10"/><path d="M9 14h2.5v2.5H9zM12.5 14H15v2.5h-2.5z"/>'],
        'lodge' => ['Lodge or cabin', '<path d="M2 12l10-8 10 8M4 10.5V20h16v-9.5M4 14h16M4 17h16M10 20v-3.5h4V20"/>'],
        'pod' => ['Pod', '<path d="M3 19c0-6.5 4-11 9-11s9 4.5 9 11zM3 19h18M10 19v-3.5a2 2 0 014 0V19"/>'],
        'tent' => ['Tent', '<path d="M12 4L3 20h18zM12 4l-3 16M12 4l3 16M2 20h20"/>'],
        'bed' => ['Bed', '<path d="M3 6v13M3 13h18v6M21 19v-6a3 3 0 00-3-3h-6v3M6.5 12a2 2 0 110-4 2 2 0 010 4z"/>'],
        'hottub' => ['Hot tub', '<path d="M3 12h18v2a6 6 0 01-6 6H9a6 6 0 01-6-6zM8 9c0-1.2 1-1.6 1-2.8S8 4.8 8 3.8M12 9c0-1.2 1-1.6 1-2.8s-1-1.4-1-2.4M16 9c0-1.2 1-1.6 1-2.8s-1-1.4-1-2.4"/>'],
        'dog' => ['Dogs welcome', '<ellipse cx="7" cy="9" rx="1.6" ry="2.1"/><ellipse cx="11" cy="6.5" rx="1.6" ry="2.1"/><ellipse cx="15.5" cy="7" rx="1.6" ry="2.1"/><ellipse cx="18.5" cy="11" rx="1.5" ry="2"/><path d="M12.5 11.5c-3 0-6 3.5-6 6 0 2 1.6 2.5 3 2 1.5-.5 2.5-.5 4 0 1.5.5 3 0 3-2 0-2.5-1.5-6-4-6z"/>'],
        'fire' => ['Wood burner', '<path d="M12 3c1 3 5 5 5 10a5 5 0 01-10 0c0-3 2-4 2-6 1.5 1 2 2 2 3.5 1-1.5 1.5-4.5 1-7.5zM5 21h14"/>'],
        'wifi' => ['Wi-Fi', '<path d="M2.5 9a14 14 0 0119 0M5.5 12.5a9.5 9.5 0 0113 0M8.5 16a5 5 0 017 0"/><circle cx="12" cy="19.3" r=".9"/>'],
        'car' => ['Parking', '<path d="M4 16v-4l2-5h12l2 5v4zM4 16v2.5M20 16v2.5M4 12h16"/><circle cx="7.5" cy="14" r=".9"/><circle cx="16.5" cy="14" r=".9"/>'],
        'tree' => ['Woods', '<path d="M12 3l6 8h-3l4 5H5l4-5H6zM12 16v5"/>'],
        'mountain' => ['Hills', '<path d="M2 20L9 7l4 7 2-3 7 9zM7.3 10.2l1.7 2 1.6-1.6"/>'],
        'walk' => ['Walks', '<circle cx="13" cy="4.5" r="1.6"/><path d="M10 21l2-6 3 3v3M12 15l1-5-3 2-1 3.5M13 10l2 3h3M18 8v13"/>'],
        'bike' => ['Cycling', '<circle cx="6" cy="16" r="3.5"/><circle cx="18" cy="16" r="3.5"/><path d="M6 16l4-7h5l3 7M10 9L9 7H7M15 9l-3 7"/>'],
        'lake' => ['Lake or river', '<path d="M2 9c2 0 2-1.5 4-1.5S8 9 10 9s2-1.5 4-1.5S16 9 18 9s2-1.5 4-1.5M2 14c2 0 2-1.5 4-1.5S8 14 10 14s2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M2 19c2 0 2-1.5 4-1.5S8 19 10 19s2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5"/>'],
        'bird' => ['Wildlife', '<path d="M3 14c3 0 5.5-2 7-5.5 1 3 3 5 6 5l5-2.5-3 4.5c-2 3-6.5 4.5-10 2.5-1.8-1-3.5-2.5-5-4z"/><circle cx="16.5" cy="10.5" r=".7"/>'],
        'canoe' => ['Water sports', '<path d="M2 15.5c4 3 16 3 20 0zM6 6l11 11M4.5 4.5l2.5 2.5M16 16l3 3"/>'],
        'fish' => ['Fishing', '<path d="M3 12c3-4 9-5 13-2l5-3-1.2 5 1.2 5-5-3c-4 3-10 2-13-2z"/><circle cx="15" cy="11" r=".7"/>'],
        'cake' => ['Cakes', '<path d="M4 21V13h16v8zM3 21h18"/><path d="M4 16c1.3 1.3 2.7 1.3 4 0 1.3 1.3 2.7 1.3 4 0 1.3 1.3 2.7 1.3 4 0 1.3 1.3 2.7 1.3 4 0"/><path d="M8 13V10M12 13V10M16 13V10M8 7.5c.8-.8.8-1.7 0-2.5-.8.8-.8 1.7 0 2.5zM12 7.5c.8-.8.8-1.7 0-2.5-.8.8-.8 1.7 0 2.5zM16 7.5c.8-.8.8-1.7 0-2.5-.8.8-.8 1.7 0 2.5z"/>'],
        'wheat' => ['Bread', '<path d="M12 22V8"/><path d="M12 8c-2-1-3-3-2.5-5 2 .5 3 2.5 2.5 5zM12 8c2-1 3-3 2.5-5-2 .5-3 2.5-2.5 5zM12 13c-2-1-4-1-5.5-3 2-.5 4 0 5.5 3zM12 13c2-1 4-1 5.5-3-2-.5-4 0-5.5 3zM12 18c-2-1-4-1-5.5-3 2-.5 4 0 5.5 3zM12 18c2-1 4-1 5.5-3-2-.5-4 0-5.5 3z"/>'],
        'pizza' => ['Pizza', '<path d="M12 21L3.5 6.5a14 14 0 0 1 17 0z"/><path d="M5 9a11 11 0 0 1 14 0"/><circle cx="10" cy="11.5" r="1.2"/><circle cx="14" cy="13" r="1.2"/><circle cx="12" cy="16.5" r="1"/>'],
        'burger' => ['Burgers', '<path d="M4 10a8 5 0 0 1 16 0z"/><path d="M3 13h18M4 16h16v1.5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/><path d="M3.5 13c1.5 1.3 3 1.3 4.2 0 1.3 1.3 2.8 1.3 4.3 0 1.4 1.3 2.9 1.3 4.3 0 1.2 1.3 2.7 1.3 4.2 0"/>'],
        'fries' => ['Fries', '<path d="M5 10h14l-2 11H7z"/><path d="M7 10V4l2 1v5M10.5 10V3l2 1v6M14 10V4l2 1v5"/>'],
        'wrap' => ['Wraps', '<path d="M5 19L17 7a3 3 0 0 1 4 4L9 23"/><path d="M5 19l-2 2M9 15l3 3M12 12l3 3"/>'],
        'bowl' => ['Salads and bowls', '<path d="M3 11h18a9 7 0 0 1-18 0z"/><path d="M8 11c0-3 2-5 4-6M12 11c0-2 1.5-4 4-4.5M7 8c1 0 2 .7 2.5 1.6"/>'],
        'cup' => ['Drinks', '<path d="M6 8h12l-1.5 13h-9z"/><path d="M5 8h14M12 8l2-5h3"/>'],
        'icecream' => ['Puddings', '<path d="M8 12l4 10 4-10"/><path d="M7 12a5 5 0 1 1 10 0z"/><path d="M9.5 8.5c.8-.6 1.6-.8 2.5-.8"/>'],
        'drumstick' => ['Chicken', '<path d="M14 4a6 6 0 0 1 6 6c0 4-4 6-7 5l-4 4a2 2 0 1 1-3-3 2 2 0 1 1 3-3l-.5-.5C7 11 9 4 14 4z"/>'],
        'tag' => ['Deals', '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>'],
        'chilli' => ['Hot', '<path d="M17 6c2 4-2 14-12 14 4-2 7-7 8-12 .5-2 2.5-3 4-2z"/><path d="M17 6c0-2 1-3 3-3"/>'],
        'clock' => ['On time', '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l3 2M10 2h4M12 2v3"/>'],
        'chef' => ['Chefs', '<path d="M7 14a4 4 0 0 1-1-7.8A4 4 0 0 1 12 3a4 4 0 0 1 6 3.2A4 4 0 0 1 17 14z"/><path d="M7 14v6h10v-6M7 17h10"/>'],
        'bike' => ['Delivery', '<circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M6 17l4-7h5l3 7M14 6h3l1 4M9 10H6"/>'],
        'bag' => ['Collection', '<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
        'face' => ['Facial', '<circle cx="12" cy="10" r="6.5"/><path d="M9.5 9h.01M14.5 9h.01M10 12.5c1.2.9 2.8.9 4 0M7 20c1.4-1.6 3.1-2.4 5-2.4s3.6.8 5 2.4"/>'],
        'massage' => ['Massage', '<path d="M3 15h18M5 15v4M19 15v4"/><circle cx="7" cy="11.5" r="2"/><path d="M10 13h9M12 6.5c1.5-1 3-1 4.5 0M13 9c1-.6 2-.6 3 0"/>'],
        'nails' => ['Nails', '<path d="M9 21V11a3 3 0 0 1 6 0v10z"/><path d="M10 8V4.5h4V8M9 15h6"/>'],
        'lotus' => ['Wellbeing', '<path d="M12 19c-2.5-2-3.5-5-2-9 1 .8 1.7 1.7 2 3 .3-1.3 1-2.2 2-3 1.5 4 .5 7-2 9z"/><path d="M12 19c-4 0-7-2-8.5-5.5 2-.3 3.8 0 5.3 1M12 19c4 0 7-2 8.5-5.5-2-.3-3.8 0-5.3 1M4 21h16"/>'],
        'brow' => ['Brows and lashes', '<path d="M3 9c3-2.5 6-3 9-2M21 13c-2.6 3-5.6 4.5-9 4.5S5.6 16 3 13c2.6-3 5.6-4.5 9-4.5s6.4 1.5 9 4.5z"/><circle cx="12" cy="13" r="2.2"/><path d="M7 17.5l-1 2M12 18v2.2M17 17.5l1 2"/>'],
        'drop' => ['Oils', '<path d="M12 3c3 4 5.5 7 5.5 10.5a5.5 5.5 0 0 1-11 0C6.5 10 9 7 12 3z"/><path d="M9.5 14a2.5 2.5 0 0 0 2.5 2.5"/>'],
        'leaf' => ['Natural', '<path d="M5 19C5 10 10 5 20 4c0 10-5 15-14 15z"/><path d="M5 19l9-9"/>'],
        'brush' => ['Make-up', '<path d="M14 3l7 7-7.5 3.5L10.5 10.5z"/><path d="M10.5 10.5L4 17a2.1 2.1 0 0 0 3 3l6.5-6.5"/>'],
        'candle' => ['Relax', '<path d="M8 21V11h8v10zM6 21h12"/><path d="M12 11V9M12 3c1.5 1.7 1.5 3.3 0 4.5-1.5-1.2-1.5-2.8 0-4.5z"/>'],
        'gift' => ['Gift', '<path d="M4 10h16v4H4zM5 14h14v7H5zM12 10v11"/><path d="M12 10c-1-3-5-4-5-1.5S10 10 12 10zm0 0c1-3 5-4 5-1.5S14 10 12 10z"/>'],
        'star' => ['Star', '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>'],
        'coffee' => ['Breakfast', '<path d="M4 9h13v4.5a5.5 5.5 0 01-5.5 5.5h-2A5.5 5.5 0 014 13.5zM17 10h1.5a2.3 2.3 0 010 4.6H17M8 3c0 1.5 1 1.5 1 3M12 3c0 1.5 1 1.5 1 3"/>'],
        'key' => ['Self check-in', '<circle cx="8" cy="15" r="4"/><path d="M11 12l8.5-8.5M16 7l2.2 2.2M13.8 9.2l2 2"/>'],
        'sun' => ['Garden', '<circle cx="12" cy="12" r="4"/><path d="M12 2v2.2M12 19.8V22M2 12h2.2M19.8 12H22M5 5l1.6 1.6M17.4 17.4L19 19M5 19l1.6-1.6M17.4 6.6L19 5"/>'],
        'list' => ['List', '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>'],
        'pin' => ['Location', '<path d="M12 21s-7-6.5-7-12a7 7 0 0114 0c0 5.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>'],
    ];

    /** Facilities shown as icons on Cottage's place cards: facility => icon. */
    public const AMENITY_ICONS = ['wifi' => 'wifi', 'hottub' => 'hottub', 'woodburner' => 'fire', 'fireplace' => 'fire', 'firepit' => 'fire', 'parking' => 'car', 'evcharger' => 'car',
        'view' => 'mountain', 'garden' => 'sun', 'enclosed' => 'sun', 'water' => 'lake', 'kitchen' => 'coffee', 'kettle' => 'coffee', 'bath' => 'hottub', 'ensuite' => 'bed', 'groundfloor' => 'bed', 'bbq' => 'fire'];

    /** An icon from the set, as an SVG drawn in the text colour. */
    public static function icon(string $key, int $size = 48): string
    {
        $i = self::ICONS[$key] ?? null;
        return $i ? '<svg class="ico" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $i[1] . '</svg>' : '';
    }

    /** Second looks some sections can take: section type => [value => label]. */
    public const STYLES = [
        'booking' => ['inline' => 'Across the section: guests, date and times side by side', 'form' => 'The full booking form', 'bar' => 'A slim bar: party, date, then the booking page'],
        'stay' => ['inline' => 'Across the section: arriving, nights and guests', 'form' => 'The full room search'],
        'vouchers' => ['row' => 'Across the section: amounts to pick from', 'embed' => 'On the page: the full voucher form', 'button' => 'Words and a button'],
        'order' => ['inline' => 'On the page: the order menu, basket and checkout', 'button' => 'Words and a button'],
        'quotes' => ['rotate' => 'One at a time, over the photo', 'cards' => 'Side by side, beside the photo'],
        'dishes' => ['tabs' => 'Tabs, one for each part of the menu', 'sides' => 'One row: sides, drinks and puddings'],
        'cards' => ['plain' => 'Cards with a photo and words', 'promos' => 'Promo tiles: one big, two small and one wide, words over the photos', 'prices' => 'Price cards: the first line of the words is the price, then one line for each thing included'],
    ];

    /** Buttons the welcome section can show. */
    public const BUTTONS = ['book' => 'Book a table', 'stay' => 'Book a stay', 'menu' => 'See the menu', 'order' => 'Order online', 'vouchers' => 'Gift vouchers', 'events' => 'What’s on', 'groups' => 'Groups & parties', 'spa' => 'Spa & leisure', 'packages' => 'Packages', 'shop' => 'Shop', 'contact' => 'Contact us'];

    /**
     * Pages every template site has for BookSuite's booking pages, in the template's own header and footer:
     * path => what it shows. A page of the venue's own at the same path comes first. BookSuite's standard pages
     * (/r/{venue}/menu and the rest) keep their own looks, for businesses that don't use a template.
     */
    public const BOOKING_PAGES = ['book-a-table' => 'book', 'rooms' => 'stay', 'our-menu' => 'menu', 'order-online' => 'order', 'gift-vouchers' => 'vouchers', 'whats-on' => 'events', 'groups-and-parties' => 'groups', 'spa-and-leisure' => 'spa', 'packages' => 'packages', 'shop' => 'shop', 'contact' => 'contact', 'account' => 'account', 'checkout' => 'checkout'];

    /** Fonts on offer (keys of MenuPrint::FONTS). */
    public const FONTS = ['jakarta', 'sourceserif', 'montserrat', 'helvetica', 'avenir', 'futura', 'opensans', 'arimo', 'dmsans', 'overlock', 'philosopher', 'playfair', 'cormorant', 'didot', 'georgia', 'garamond', 'palatino', 'kalam'];

    /** Paths a site page can't use: BookSuite's own pages on a venue's address. */
    public const RESERVED = ['r', 'b', 'o', 't', 'w', 'p', 'site', 'app', 'login', 'logout', 'register', 'forgot', 'reset-password', 'password', 'admin', 'verify', 'email', 'invite', 'join', 'api', 'storage', 'assets', 'widget', 'widget-js', 'downloads', 'up', 'robots-txt', 'sitemap', 'favicon-ico'];

    /**
     * The stays a website shows. The Suite demo is a hotel, so it shows its rooms only (no cottages, huts or apartments).
     */
    public static function stayTypes(Restaurant $r)
    {
        $q = $r->stayTypes()->where('active', true);
        if (request()->attributes->get('site_rooms_only') && $r->stayTypes()->where('active', true)->where('kind', 'room')->exists()) {
            $q->where('kind', 'room');
        }
        return $q;
    }

    public static function template(array $site): array
    {
        return self::TEMPLATES[$site['template'] ?? 'fresh'] ?? self::TEMPLATES['fresh'];
    }

    /** What the venue can show: features the section types need. */
    public static function has(Restaurant $r, string $need): bool
    {
        return match ($need) {
            'tables' => $r->takesTables(),
            'stays' => (bool) $r->setting('stays_on') && $r->allows('stays'),
            'events' => $r->allows('events'),
            'functions' => $r->allows('functions') && $r->functionSpaces()->where('active', true)->exists(),
            'ordering' => $r->allows('ordering') && ($r->setting('collection_on') || $r->setting('delivery_on')),
            'vouchers' => $r->allows('vouchers'),
            'leisure' => $r->allows('leisure') && (bool) \App\Support\Leisure::enabled($r),
            'packages' => $r->allows('packages') && self::has($r, 'stays') && $r->stayPackages()->where('active', true)->exists(),
            'shop' => $r->allows('shop') && $r->shops()->where('visible', true)->exists() && $r->menus()->where('kind', 'products')->where('visible', true)->exists(),
            default => true,
        };
    }

    /** Section types this venue can add. */
    public static function sectionTypes(Restaurant $r): array
    {
        return array_filter(self::SECTIONS, fn ($s) => empty($s['needs']) || self::has($r, $s['needs']));
    }

    /** A first draft from what BookSuite already knows: name, intro, photos, menus, hours, address. */
    public static function starter(Restaurant $r): array
    {
        $intro = trim((string) ($r->setting('booking_intro') ?: $r->setting('intro') ?: ''));
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $buttons = array_keys(array_filter(['book' => $r->takesTables(), 'stay' => self::has($r, 'stays'), 'menu' => $r->menus()->where('visible', true)->exists(), 'order' => self::has($r, 'ordering')]));
        $home = [
            $sec('hero', ['heading' => $r->name, 'text' => $intro ?: __('Welcome. Book a table, see the menu or come and find us.'), 'photo' => '', 'buttons' => array_slice($buttons, 0, 3)]),
            $sec('about', ['heading' => __('About us'), 'text' => __('Tell guests who you are: the food, the people and what makes a visit special.'), 'photo' => '', 'side' => 'right']),
        ];
        if ($r->menus()->where('visible', true)->exists()) {
            $home[] = $sec('menu', ['heading' => __('From the menu'), 'text' => '', 'count' => 6]);
        }
        if ($r->takesTables()) {
            $home[] = $sec('booking', ['heading' => __('Book a table'), 'text' => __('Choose a day and time, and we’ll see you soon.')]);
        } elseif (self::has($r, 'stays')) {
            $home[] = $sec('stay', ['heading' => __('Stay with us'), 'text' => '']);
        }
        $home[] = $sec('hours', ['heading' => __('Opening times'), 'lines' => self::hoursLines($r)]);
        $home[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true]);
        $pages = [['slug' => '', 'title' => __('Home'), 'nav' => true, 'sections' => $home]];
        if ($r->menus()->where('visible', true)->exists()) {
            $pages[] = ['slug' => 'our-menu', 'title' => __('Menu'), 'nav' => true, 'sections' => [$sec('fullmenu', ['kicker' => $r->name, 'heading' => __('Our menu'), 'text' => __('Vegan, vegetarian and gluten-free marked, with every allergen.')])]];
        }
        $pages[] = ['slug' => 'contact', 'title' => __('Contact'), 'nav' => true, 'sections' => [$sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true]), $sec('form', ['kicker' => __('Get in touch'), 'heading' => __('Send us a message'), 'text' => __('We’ll reply by email as soon as we can.')]), $sec('hours', ['heading' => __('Opening times'), 'lines' => self::hoursLines($r)])]];
        return ['template' => 'fresh', 'accent' => '', 'head' => '', 'body' => '', 'hero' => '', 'pages' => $pages,
            'social' => ['instagram' => '', 'facebook' => '', 'tiktok' => ''], 'footer' => '', 'topline' => '', 'seo_title' => '', 'seo_description' => ''];
    }

    /** A full home page in the spirit of a template, with the venue's own details and photos and wording to change. */
    /** The Cottage template's home page, from the business's own places to stay and photos. */
    private static function cottageLayout(Restaurant $r, array $pics, \Closure $sec): array
    {
        $types = self::stayTypes($r)->get();
        $typePics = $types->flatMap(fn ($t) => (array) $t->photos)->all();
        $rp = array_values(array_intersect($typePics, $pics)) ?: $pics;
        $all = array_values(array_unique(array_merge($rp, $pics)));
        $pic = fn (int $i) => $all ? $all[$i % count($all)] : '';
        // Scenery photos lead the banner and the big photo sections when the business has chosen some.
        $land = self::scenery($r);
        $land = array_values(array_unique(array_merge(array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $land, true))), $land)));
        $lp = fn (int $i, string $or) => $land ? $land[$i % count($land)] : $or;
        $icon = ['room' => 'bed', 'apartment' => 'key', 'cottage' => 'cottage', 'house' => 'house', 'lodge' => 'lodge', 'caravan' => 'pod', 'pod' => 'pod', 'tent' => 'tent', 'pitch' => 'tent', 'dorm' => 'bed'];
        $word = ['room' => ['room', 'rooms'], 'apartment' => ['apartment', 'apartments'], 'cottage' => ['cottage', 'cottages'], 'house' => ['house', 'houses'], 'lodge' => ['lodge', 'lodges'],
            'caravan' => ['caravan', 'caravans'], 'pod' => ['pod', 'pods'], 'tent' => ['glamping tent', 'glamping tents'], 'pitch' => ['pitch', 'pitches'], 'dorm' => ['bunkhouse', 'bunkhouses']];
        // One icon for each kind of place, with how many there are; then what every stay has.
        $row = [];
        foreach ($types->groupBy('kind') as $k => $list) {
            $n = $list->count();
            $row[] = ['icon' => $icon[$k] ?? 'cottage', 'title' => $n . ' ' . __(($word[$k] ?? ['place', 'places'])[$n === 1 ? 0 : 1]), 'text' => '', 'photo' => '', 'link' => ''];
        }
        if ($types->contains(fn ($t) => $t->pets)) { $row[] = ['icon' => 'dog', 'title' => __('Dogs welcome'), 'text' => '', 'photo' => '', 'link' => '']; }
        foreach ([['wifi', __('Free Wi-Fi')], ['car', __('Parking')], ['tree', __('Quiet setting')]] as [$ik, $it]) {
            if (count($row) < 5) { $row[] = ['icon' => $ik, 'title' => $it, 'text' => '', 'photo' => '', 'link' => '']; }
        }
        $cards = $types->take(3)->values()->map(function ($t, $i) use ($pic) {
            $ph = collect((array) $t->photos)->first() ?: $pic($i);
            $d = trim((string) preg_replace('/\s+/', ' ', (string) $t->description));
            $first = $d !== '' ? (preg_match('/^(.{20,140}?[.!?])(\s|$)/u', $d, $m) ? $m[1] : \Illuminate\Support\Str::limit($d, 120)) : '';
            return ['icon' => '', 'title' => $t->name, 'text' => __('Sleeps :v1', ['v1' => $t->sleeps]) . ($first !== '' ? '. ' . $first : ''), 'photo' => $ph, 'link' => 'stay'];
        })->all();
        $out = [
            $sec('hero', ['kicker' => __('Welcome to'), 'heading' => $r->name, 'text' => __('Cottages and lodges in a beautiful spot. Choose your dates and see what’s free.'), 'photo' => $lp(0, $rp[0] ?? $pic(0)), 'photos' => $land ? array_slice($land, 0, 3) : array_slice($rp, 0, 3), 'buttons' => []]),
            $sec('stay', ['kicker' => '', 'heading' => '', 'text' => '', 'style' => 'inline']),
            $sec('icons', ['kicker' => __('Welcome'), 'heading' => __('A place to slow down'), 'text' => __('Tell guests about the place: the setting, the views, how the cottages came to be, and what makes a stay here special.'), 'items' => $row]),
        ];
        $usedPics = [];
        $tiles = self::collectionTiles($types, $usedPics);
        $dest = [];
        foreach ($types->filter(fn ($t) => trim((string) $t->area) !== '')->groupBy(fn ($t) => trim((string) $t->area)) as $area => $list) {
            $dest[] = ['collphoto' => (string) ($list->flatMap(fn ($t) => (array) $t->photos)->first(fn ($p) => ! in_array($p, $usedPics, true)) ?: ($list->first(fn ($t) => ! empty($t->photos))?->photos[0] ?? '')), 'icon' => '', 'title' => $area, 'text' => __('Tell guests what :v1 is like: the scenery, the villages, and the best things to do.', ['v1' => $area]), 'photo' => $lp(count($dest) + 2, (string) ($list->first(fn ($t) => ! empty($t->photos))?->photos[0] ?? '')), 'link' => '', 'filter' => ''];
        }
        $out = array_merge($out, array_filter([
            $tiles ? $sec('collections', ['heading' => __('Popular collections'), 'text' => __('Bring the dog, gather the whole family or slip away for two: our places to stay, gathered by the kind of break you have in mind.'), 'items' => array_slice($tiles, 0, 12)]) : null,
            count($dest) > 1 ? $sec('collections', ['heading' => __('Where to stay'), 'text' => __('From cottages by the lakes to hideaways high in the fells: our places to stay, gathered by where they are. Choose one to see them all.'), 'items' => array_map(fn ($d) => ['icon' => '', 'title' => $d['title'], 'text' => '', 'photo' => $d['collphoto'], 'link' => '', 'filter' => 'a:' . $d['title']], array_map(fn ($d, $i) => $land ? ['collphoto' => $land[($i + 2) % count($land)]] + $d : $d, $dest, array_keys($dest)))]) : null,
        ]));
        $out = array_merge($out, [
            $sec('features', ['kicker' => __('Explore'), 'heading' => __('Days out from the door, and plenty to do when you get back'), 'items' => [
                ['icon' => 'walk', 'title' => __('Walks'), 'text' => __('Routes for every pace, from a stroll by the water to a day on the tops.'), 'photo' => '', 'link' => ''],
                ['icon' => 'lake', 'title' => __('Lakes and rivers'), 'text' => __('Swim, paddle or sit by the water with a flask and a good book.'), 'photo' => '', 'link' => ''],
                ['icon' => 'bike', 'title' => __('Cycling'), 'text' => __('Quiet lanes and trails, with somewhere safe to keep the bikes.'), 'photo' => '', 'link' => ''],
                ['icon' => 'tree', 'title' => __('Woods and wildlife'), 'text' => __('Red squirrels, deer and birds of prey, often right outside the window.'), 'photo' => '', 'link' => ''],
            ]]),
            $sec('cta', ['kicker' => '', 'heading' => __('Slow mornings, long walks and starry nights'), 'text' => '', 'label' => __('Check availability'), 'link' => 'stay', 'photo' => $lp(1, $pic(3))]),
            $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'cards', 'items' => [
                ['title' => __('Guest name'), 'text' => __('Paste a few words a guest wrote about their stay.'), 'photo' => '', 'link' => ''],
                ['title' => __('Guest name'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => '', 'link' => ''],
                ['title' => __('Guest name'), 'text' => __('And one more: what they loved most.'), 'photo' => '', 'link' => ''],
            ]]),
            $sec('rooms', ['kicker' => __('Stay'), 'heading' => __('Choose your place to stay'), 'text' => __('Each one is different. Choose your dates to see what’s free and the price for your stay.'), 'count' => 4]),
        ]);
        if (self::has($r, 'packages')) {
            $out[] = $sec('packages', ['kicker' => __('Breaks'), 'heading' => __('Short breaks'), 'text' => __('Everything in one price. Choose a break, then your dates.'), 'count' => 3]);
        }
        if ($r->allows('vouchers')) {
            $out[] = $sec('vouchers', ['kicker' => __('Gifts'), 'heading' => __('Give a stay'), 'text' => __('A gift voucher for a stay, sent by email.'), 'style' => 'row']);
        }
        $out[] = $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($all, 0, 5), 'layout' => 'strip']);
        $j = self::journal($r);
        $out[] = $sec('cards', ['kicker' => __('Journal'), 'heading' => __('Ideas for your stay'), 'text' => '', 'items' => array_map(fn ($a) => ['icon' => '', 'title' => $a['title'], 'text' => $a['teaser'], 'photo' => $a['photo'], 'link' => '/' . $a['slug']], $j)]);
        $dogs = $types->contains(fn ($t) => $t->pets);
        $out[] = $sec('faq', ['kicker' => __('Good to know'), 'heading' => __('Questions guests ask'), 'text' => '', 'items' => array_values(array_filter([
            ['title' => __('What time can we arrive and leave?'), 'text' => __('Check-in is from :v1 and check-out by :v2 on most places. Each place’s page shows its own times.', ['v1' => $r->setting('stay_check_in') ?: '4pm', 'v2' => $r->setting('stay_check_out') ?: '10am'])],
            ['title' => __('Is there a minimum stay?'), 'text' => __('Most places take short breaks of two or three nights and whole weeks. Choose your dates on a place’s calendar to see what you can book from each day.')],
            $dogs ? ['title' => __('Can we bring our dog?'), 'text' => __('Many of our places welcome dogs: look for the dog on the card, or use the Dogs welcome filter. A dog pack with a bed, bowls and a towel can be added when you book.')] : null,
            ['title' => __('How do we pay?'), 'text' => __('A deposit secures your booking, and the balance is due a few weeks before you arrive. Pay it all at once or in stages from Your bookings, where you’ll also find your invoice.')],
            ['title' => __('What’s provided?'), 'text' => __('Bed linen, towels, Wi-Fi and a starter pack of logs where there’s a stove. Each place lists its facilities, and extras like a welcome hamper can be added before you arrive.')],
            ['title' => __('How do we get the key?'), 'text' => __('Your arrival details, with directions, parking and the key, appear in Your bookings a few days before you arrive.')],
        ]))]);
        $out[] = $sec('newsletter', ['kicker' => __('Stay in touch'), 'heading' => __('Late deals and news by email'), 'text' => __('Be first to hear about late availability, new places and offers. Now and then, never too often.')]);
        return $out;
    }

    /**
     * A website about one place to stay: the Holiday home template, or the Cottage template with only one place.
     * Its booking page is that place's own page (photos, calendar, booking) instead of a list to choose from.
     */
    public static function single(Restaurant $r, array $site): ?\App\Models\StayType
    {
        $tpl = $site['template'] ?? '';
        if (! in_array($tpl, ['home', 'cottage'], true) || ! self::has($r, 'stays')) {
            return null;
        }
        $types = self::stayTypes($r)->orderBy('sort')->orderBy('id')->get();
        if ($tpl === 'cottage' && $types->count() !== 1) {
            return null;
        }
        return $types->firstWhere('id', (int) ($site['stay_focus'] ?? 0)) ?? $types->first();
    }

    /** The Holiday home template: the house first (photos, calendar, booking), then the area, words, questions and contact. */
    private static function homeLayout(Restaurant $r, \App\Models\StayType $t, \Closure $sec): array
    {
        $ph = array_values((array) $t->photos);
        $pic = fn (int $i) => $ph ? $ph[$i % count($ph)] : '';
        $first = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $t->description)));
        $first = $first !== '' && preg_match('/^(.{20,160}?[.!?])(\s|$)/u', $first, $m) ? $m[1] : \Illuminate\Support\Str::limit($first, 140);
        $out = [
            $sec('hero', ['kicker' => $t->placeText() ?: __('Welcome'), 'heading' => $t->name, 'text' => $first, 'photo' => $pic(0), 'photos' => array_slice($ph, 0, 4), 'video' => '', 'style' => 'photo',
                'buttons' => ['stay']]),
            $sec('property', []),
            $sec('features', ['kicker' => __('The area'), 'heading' => __('Days out from the door'), 'items' => [
                ['icon' => 'walk', 'title' => __('Walks'), 'text' => __('Routes for every pace start at the gate, from a stroll by the water to a day on the tops.'), 'photo' => '', 'link' => ''],
                ['icon' => 'lake', 'title' => __('Lakes and rivers'), 'text' => __('Swim, paddle or sit by the water with a flask and a good book.'), 'photo' => '', 'link' => ''],
                ['icon' => 'bike', 'title' => __('Cycling'), 'text' => __('Quiet lanes and trails, with somewhere safe to keep the bikes.'), 'photo' => '', 'link' => ''],
                ['icon' => 'tree', 'title' => __('Woods and wildlife'), 'text' => __('Red squirrels, deer and birds of prey, often right outside the window.'), 'photo' => '', 'link' => ''],
            ]]),
            $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($ph, 4, 5) ?: array_slice($ph, 0, 5), 'layout' => 'strip']),
            $sec('faq', ['kicker' => __('Good to know'), 'heading' => __('Questions guests ask'), 'text' => '', 'items' => array_values(array_filter([
                ['title' => __('What time can we arrive and leave?'), 'text' => __('Check-in is from :v1 and check-out by :v2.', ['v1' => $t->check_in ?: ($r->setting('stay_check_in') ?: '4pm'), 'v2' => $t->check_out ?: ($r->setting('stay_check_out') ?: '10am')])],
                ['title' => __('Is there a minimum stay?'), 'text' => __('Choose your arrival day on the calendar to see the stays you can book from it, with the price.')],
                $t->pets ? ['title' => __('Can we bring our dog?'), 'text' => __('Yes, dogs are welcome. A dog pack with a bed, bowls and a towel can be added when you book.')] : null,
                ['title' => __('How do we pay?'), 'text' => __('A deposit secures your booking, and the balance is due before you arrive. Pay it all at once or in stages from Your bookings, where you’ll also find your invoice.')],
                ['title' => __('How do we get the key?'), 'text' => __('Your arrival details, with directions, parking and the key safe code, appear in Your bookings a few days before you arrive.')],
            ]))]),
            $sec('newsletter', ['kicker' => __('Stay in touch'), 'heading' => __('Free dates and news by email'), 'text' => __('Hear first when dates come free, and about offers. Now and then, never too often.')]),
        ];
        if ($r->allows('vouchers')) {
            $out[] = $sec('vouchers', ['kicker' => __('Gifts'), 'heading' => __('Give a stay'), 'text' => __('A gift voucher for a stay, sent by email.'), 'style' => 'row']);
        }
        $out[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
        return $out;
    }

    /** The demo journal: a few articles with a photo each (written for BookSuite's demo, editable like any page). */
    public static function journal(Restaurant $r): array
    {
        $pics = self::stayTypes($r)->get()->flatMap(fn ($t) => (array) $t->photos)->values()->all();
        $pic = fn (int $i) => $pics ? $pics[$i % count($pics)] : '';
        return [
            ['slug' => 'journal-walks', 'title' => __('Five easy walks from the door'), 'photo' => $pic(1), 'teaser' => __('Gentle routes for the first afternoon, when you’d rather not get back in the car.'),
             'body' => __("Most of our places have a walk that starts at the gate. On the first afternoon, that’s all you need: an hour or two, a view, and back for tea.\n\nAsk us for the route cards for your place. Each one shows the distance, the climb, where the stiles are, and whether it suits a dog or a pushchair.\n\nA few favourites: the lakeshore path, flat and sheltered on a windy day; the beck walk, through woods to a waterfall; the low fell, a short climb for a big view; the old corpse road between two villages; and the evening loop, timed for the sunset.\n\nWhatever the forecast says, pack a waterproof. The weather changes quickly up here, and it’s part of the fun.")],
            ['slug' => 'journal-rainy-day', 'title' => __('What to do on a rainy day'), 'photo' => $pic(5), 'teaser' => __('Galleries, cafés, a steam railway and an afternoon by the stove.'),
             'body' => __("Rain is part of the scenery here: it’s what makes everything so green. And there’s plenty to do while it passes.\n\nTake a trip on a lake steamer and watch the weather roll over the fells from under cover. Visit a small museum or gallery in town. Find a café with a window seat and a slab of cake.\n\nOr stay in. Light the stove, open a jigsaw, and let the afternoon go slowly. Most of our places have games and books on the shelf, and a basket of logs can be added to your stay before you arrive.\n\nWhen it clears, the waterfalls are at their best.")],
            ['slug' => 'journal-dogs', 'title' => __('Bringing the dog: what to pack'), 'photo' => $pic(9), 'teaser' => __('A short list for a happy holiday, for them and for you.'),
             'body' => __("Many of our places welcome dogs, and the walks round here are some of the best there are. A little planning makes the week easier.\n\nPack their bed and a familiar blanket, food for the week, a towel for muddy paws, and a lead for the fields: there are sheep almost everywhere, and lambs in spring.\n\nCheck the place’s page for its dog rules: how many dogs, and which rooms they can go in. You can add our dog pack when you book, with a bed, bowls and a towel waiting when you arrive.\n\nAnd ask us for the dog-friendly pubs nearby. There are plenty.")],
        ];
    }

    /** The journal's pages: an index of articles, and one page for each. */
    /**
     * The Bakery & café template: a dark welcome photo with a zigzag edge, the bakery's story, the shop's products
     * as photos with a white label, the café on a full-width photo, what's on the café menu, four reasons to visit,
     * a strip of photos, book a table, gift vouchers, opening times and how to find it.
     */
    public static function bakeryLayout(Restaurant $r, array $pics, callable $sec): array
    {
        // The first photo whose name has one of the words (real photos first, then the drawn ones), else any.
        $by = fn (string|array $words, int $i) => collect((array) $words)->map(fn ($w) => collect($pics)->first(fn ($p) => str_contains($p, $w)))->filter()->first() ?? ($pics ? $pics[$i % count($pics)] : '');
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true))) ?: array_slice($pics, 0, 3);
        $shop = self::has($r, 'shop');
        $book = $r->takesTables();
        $out = [
            $sec('hero', ['kicker' => __('Fresh every morning'), 'heading' => $r->name, 'text' => __('Bread, cakes and pastries baked by hand, with a café to sit and enjoy them.'), 'photo' => $hero[0] ?? '', 'photos' => $hero, 'video' => '', 'buttons' => array_values(array_filter([$book ? 'book' : null, $shop ? 'shop' : 'menu']))]),
            $sec('feature', ['kicker' => __('Our bakery'), 'heading' => __('Baked by hand, before sunrise'), 'text' => __("Tell customers how you bake: the flour, the long proves, the people.\n\nA few lines about what makes your bread and cakes worth the trip."), 'photo' => $by(['photo-cake-stand', 'bread-rack'], 1), 'side' => 'right', 'label' => $shop ? __('Visit the shop') : __('See the menu'), 'link' => $shop ? 'shop' : 'menu']),
            $sec('text', ['kicker' => __('Made for you'), 'heading' => __('Bread · Cakes · Coffee'), 'text' => __('Celebration cakes to order, loaves to take home and a seat by the window.')]),
        ];
        if ($shop) {
            $out[] = $sec('products', ['kicker' => __('From the shop'), 'heading' => __('Take something home'), 'text' => __('Order online, then collect from the counter.'), 'count' => 8]);
        }
        $out[] = $sec('cta', ['kicker' => __('The café'), 'heading' => __('Stay for breakfast, lunch or cake'), 'text' => __('Fresh coffee, toasties and the day’s bakes at the table.'), 'label' => $book ? __('Book a table') : __('See the menu'), 'link' => $book ? 'book' : 'menu', 'photo' => $by(['photo-berry-cake', 'banner-cafe'], 2), 'video' => '']);
        if ($r->menus()->where('visible', true)->where('kind', '!=', 'products')->exists()) {
            $out[] = $sec('menu', ['kicker' => __('In the café'), 'heading' => __('What’s on the menu'), 'text' => '', 'count' => 6, 'photos' => []]);
        }
        $out[] = $sec('features', ['kicker' => '', 'heading' => '', 'items' => [
            ['icon' => 'wheat', 'title' => __('Slow-proved bread'), 'text' => __('Sourdough rested overnight for flavour and a crisp crust.'), 'photo' => ''],
            ['icon' => 'cake', 'title' => __('Cakes to order'), 'text' => __('Birthdays, weddings and Friday afternoons.'), 'photo' => ''],
            ['icon' => 'coffee', 'title' => __('Good coffee'), 'text' => __('Roasted nearby, made with care.'), 'photo' => ''],
            ['icon' => 'gift', 'title' => __('Gifts'), 'text' => __('Hampers, cake boxes and gift vouchers.'), 'photo' => ''],
        ]]);
        $out[] = $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_values(array_filter([$by(['photo-cupcakes', 'scene-cupcakes'], 3), $by(['photo-cake-stand', 'scene-cake'], 4), $by(['photo-berry-cake', 'scene-coffee'], 5)])), 'layout' => 'grid']);
        if ($book) {
            $out[] = $sec('booking', ['kicker' => __('Book a table'), 'heading' => __('Join us in the café'), 'text' => __('Choose a day and time, and we’ll keep your table.'), 'photo' => '', 'style' => 'inline']);
        }
        if ($r->allows('vouchers')) {
            $out[] = $sec('vouchers', ['kicker' => __('A lovely present'), 'heading' => __('Gift vouchers'), 'text' => __('For the café, the shop or a celebration cake, sent by email.'), 'style' => 'row', 'video' => '']);
        }
        $out[] = $sec('hours', ['heading' => __('Opening times'), 'lines' => self::hoursLines($r), 'photo' => '']);
        $out[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
        return $out;
    }

    /** A line icon for part of a menu, from its name: pizzas, burgers, drinks… */
    public static function menuIcon(string $name): string
    {
        $n = mb_strtolower($name);
        foreach (['pizza' => 'pizza', 'calzone' => 'pizza', 'burger' => 'burger', 'fries' => 'fries', 'chips' => 'fries', 'side' => 'fries', 'wrap' => 'wrap', 'kebab' => 'wrap', 'taco' => 'wrap',
            'salad' => 'bowl', 'bowl' => 'bowl', 'starter' => 'bowl', 'drink' => 'cup', 'shake' => 'cup', 'dessert' => 'icecream', 'pudding' => 'icecream', 'sweet' => 'icecream',
            'chicken' => 'drumstick', 'wing' => 'drumstick', 'deal' => 'tag', 'meal' => 'tag', 'offer' => 'tag', 'hot' => 'chilli', 'spicy' => 'chilli', 'kid' => 'star'] as $k => $icon) {
            if (str_contains($n, $k)) { return $icon; }
        }
        return 'bag';
    }

    /**
     * The Takeaway template: menu icons under the header, a sliding welcome, promo tiles, dishes in tabs that add
     * straight to the basket, a deal banner, sides and drinks, a featured dish, four reasons to order, and the
     * whole order menu. Words are a starting point for the business to change.
     */
    public static function takeawayLayout(Restaurant $r, array $pics, callable $sec): array
    {
        $by = fn (string $word, int $i) => collect($pics)->first(fn ($p) => str_contains($p, $word)) ?? ($pics ? $pics[$i % count($pics)] : '');
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true))) ?: array_slice($pics, 0, 3);
        $delivers = (bool) $r->setting('delivery_on');
        return [
            $sec('ordercats'),
            $sec('hero', ['kicker' => __('New this week'), 'heading' => __('Hot from the oven'), 'text' => __('Order online for collection:delivery. Ready when you are.', ['delivery' => $delivers ? ' ' . __('or delivery') : '']), 'photo' => $hero[0] ?? '', 'photos' => $hero, 'video' => '', 'buttons' => ['order']]),
            $sec('cards', ['kicker' => '', 'heading' => '', 'text' => '', 'style' => 'promos', 'items' => [
                ['title' => __('Feeding a crowd?'), 'text' => __('Two large pizzas, a side and a big bottle, one price.'), 'photo' => $by('promo-grey', 0), 'link' => 'order'],
                ['title' => __('Free fries'), 'text' => __('With any burger ordered online on Wednesdays.'), 'photo' => $by('promo-orange', 1), 'link' => 'order'],
                ['title' => __('Thick shakes'), 'text' => __('Chocolate, strawberry or salted caramel.'), 'photo' => $by('promo-cream', 2), 'link' => 'order'],
                ['title' => __('Order online'), 'text' => __('Pay now or when you collect.'), 'photo' => $by('promo-wide', 3), 'link' => 'order'],
            ]]),
            $sec('dishes', ['kicker' => '', 'heading' => __('Our favourites'), 'text' => '', 'count' => 6, 'style' => 'tabs']),
            $sec('cta', ['kicker' => $delivers ? __('Free delivery with') : __('Every day'), 'heading' => __('Pizza of the day'), 'text' => __("£9.99 each\n\nMargherita, Garden or Hot honey, 12 inch"), 'label' => __('Order now'), 'link' => 'order', 'photo' => collect($pics)->first(fn ($p) => str_contains($p, 'band-stock')) ?? $by('band-dark', 4), 'video' => '']),
            $sec('dishes', ['kicker' => '', 'heading' => __('Goes well with'), 'text' => '', 'count' => 4, 'style' => 'sides']),
            $sec('feature', ['kicker' => __('Chef’s pick'), 'heading' => __('Wild mushroom'), 'text' => __('Garlic mushrooms, red onion, peppers and mozzarella on a slow-proved base.'), 'photo' => $by('band-cream', 5), 'side' => 'right', 'label' => __('Order now'), 'link' => 'order']),
            $sec('features', ['kicker' => '', 'heading' => '', 'items' => [
                ['icon' => 'chef', 'title' => __('Made here'), 'text' => __('Dough proved for two days, sauces made every morning.'), 'photo' => ''],
                ['icon' => 'clock', 'title' => __('On time'), 'text' => __('Choose a time and it’s hot and ready when you arrive.'), 'photo' => ''],
                ['icon' => $delivers ? 'bike' : 'bag', 'title' => $delivers ? __('To your door') : __('Easy collection'), 'text' => $delivers ? __('Local delivery, tracked from the oven to you.') : __('Skip the queue: your name on the bag.'), 'photo' => ''],
                ['icon' => 'leaf', 'title' => __('Something for everyone'), 'text' => __('Vegan cheese, gluten-free bases and allergens on every dish.'), 'photo' => ''],
            ]]),
        ];
    }

    /** The Takeaway template's deals page. */
    public static function takeawayPages(Restaurant $r): array
    {
        $pics = array_column(self::library($r), 'path');
        $all = self::takeawayLayout($r, $pics, fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra);
        $pick = fn (string $type) => collect($all)->first(fn ($x) => $x['type'] === $type);
        $banner = collect($all)->first(fn ($x) => $x['type'] === 'cta');
        return [
            ['slug' => 'deals', 'title' => __('Deals'), 'nav' => true, 'sections' => array_values(array_filter([
                $pick('ordercats'),
                ['id' => self::id(), 'type' => 'text', 'on' => true, 'kicker' => __('Save a little'), 'heading' => __('Deals and offers'), 'text' => __('This week’s offers, for collection and delivery. Choose one, then add the food you like.')],
                $pick('cards'),
                $banner,
                ['id' => self::id(), 'type' => 'dishes', 'on' => true, 'kicker' => '', 'heading' => __('Add something extra'), 'text' => '', 'count' => 4, 'style' => 'sides'],
            ]))],
        ];
    }

    /** Categories that make a treatment a package: shown as price cards, its description lists what's included. */
    public const PACKAGE_CATEGORIES = ['packages', 'package', 'spa packages', 'treatment packages', 'offers'];

    /** A spa or salon's packages: its bookable treatments filed under a "Packages" category. */
    public static function spaPackages(Restaurant $r)
    {
        return $r->spaServices()->where('active', true)->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(category)'), self::PACKAGE_CATEGORIES)
            ->orderBy('sort')->orderBy('price_pence')->get();
    }

    /** The Wellness template's photos: the welcome slides first, then the rest, so each section can take its own. */
    private static function wellnessPics(Restaurant $r, array $pics): array
    {
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
        $rest = array_values(array_diff($pics, $hero)) ?: $pics;
        return [$hero ?: array_slice($pics, 0, 3), fn (int $i) => $rest ? $rest[$i % count($rest)] : '', $rest];
    }

    /**
     * The Wellness template (beauty and spa): photos in a frame, a row of treatment icons, a strip of colour panels
     * between photos, two photo-and-words sections, an offer banner, price cards, a photo mosaic, kind words and a
     * newsletter. Words are a starting point for the business to change.
     */
    public static function wellnessLayout(Restaurant $r, array $pics, callable $sec): array
    {
        [$hero, $pic, $rest] = self::wellnessPics($r, $pics);
        // A wide picture for the offer banner, when there is one with "offer" or "banner" in its name.
        $wide = collect($rest)->first(fn ($p) => str_contains($p, 'offer')) ?? $pic(4);
        $out = [
            $sec('hero', ['kicker' => __('Beauty & spa'), 'heading' => $r->name, 'text' => __('Facials, massage, nails and brows in a calm, light space. Book online in a minute.'), 'photo' => $hero[0] ?? $pic(0), 'photos' => $hero, 'video' => '', 'buttons' => ['spa']]),
            $sec('icons', ['kicker' => __('Treatments'), 'heading' => __('What would you like today?'), 'text' => '', 'items' => [
                ['icon' => 'face', 'title' => __('Facials')], ['icon' => 'massage', 'title' => __('Massage')], ['icon' => 'nails', 'title' => __('Nails')], ['icon' => 'brow', 'title' => __('Brows & lashes')],
                ['icon' => 'drop', 'title' => __('Body')], ['icon' => 'brush', 'title' => __('Make-up')], ['icon' => 'candle', 'title' => __('Relax')], ['icon' => 'gift', 'title' => __('Gifts')],
            ]]),
            $sec('features', ['kicker' => '', 'heading' => '', 'items' => [
                ['icon' => 'lotus', 'title' => __('Unwind'), 'text' => __('Quiet rooms, warm towels and no rush. Your time is yours.'), 'photo' => ''],
                ['icon' => '', 'title' => '', 'text' => '', 'photo' => $pic(0)],
                ['icon' => 'leaf', 'title' => __('Gentle products'), 'text' => __('Skin care chosen for how it feels and what it leaves out.'), 'photo' => ''],
                ['icon' => '', 'title' => '', 'text' => '', 'photo' => $pic(1)],
            ]]),
            $sec('feature', ['kicker' => __('Beauty & spa'), 'heading' => __('Time that’s all about you'), 'text' => __("Every visit starts with a short chat about what you’d like, so each treatment fits you.\n\nTell clients what makes a visit here special: the rooms, the people, the little touches."), 'photo' => $pic(2), 'side' => 'right', 'label' => __('See treatments'), 'link' => 'spa']),
            $sec('feature', ['kicker' => __('Wellbeing'), 'heading' => __('Feel good, inside and out'), 'text' => __("Massage to ease tired muscles, facials for a fresh glow, and nails and brows to finish.\n\nSay a few words about your therapists and what each loves to do."), 'photo' => $pic(3), 'side' => 'left', 'label' => __('Meet the team'), 'link' => '/team']),
            $sec('cta', ['kicker' => __('This month'), 'heading' => __('A facial and a back massage, together'), 'text' => __('Ninety minutes of calm for less than booking the two apart.'), 'label' => __('Book now'), 'link' => 'spa', 'photo' => $wide, 'video' => '']),
            self::spaPackages($r)->isNotEmpty()
                ? $sec('spapackages', ['kicker' => __('Offers'), 'heading' => __('Packages to share or keep'), 'text' => __('Choose a package, then the day and time that suit you.'), 'count' => 3])
                : $sec('cards', ['kicker' => __('Offers'), 'heading' => __('Packages to share or keep'), 'text' => __('Choose a package, then the day and time that suit you.'), 'style' => 'prices', 'items' => self::wellnessPackages()]),
            $sec('gallery', ['kicker' => __('Inside'), 'heading' => __('A look around'), 'photos' => array_slice(array_values(array_unique(array_diff(array_merge($rest, $pics), [$wide]))), 2, 6), 'layout' => 'grid']),
            $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
                ['title' => __('Client name'), 'text' => __('Paste a few words a client wrote about their visit.'), 'photo' => ''],
                ['title' => __('Client name'), 'text' => __('Another client’s words, with their permission.'), 'photo' => ''],
            ]]),
            $sec('newsletter', ['kicker' => __('Stay in touch'), 'heading' => __('Offers and news by email'), 'text' => __('New treatments, seasonal offers and the odd free upgrade.')]),
        ];
        return $out;
    }

    /** Price cards for a beauty or spa site: a name, the price on the first line, then what's included. */
    private static function wellnessPackages(): array
    {
        return [
            ['title' => __('Quick glow'), 'text' => "£55\n" . __("Express facial\nHand and arm massage\nHerbal tea to finish"), 'photo' => '', 'link' => 'spa'],
            ['title' => __('Half day of calm'), 'text' => "£120\n" . __("Full facial\nBack, neck and shoulder massage\nFile and polish\nLight lunch"), 'photo' => '', 'link' => 'spa'],
            ['title' => __('The full pamper'), 'text' => "£185\n" . __("Full body massage\nSignature facial\nBrow shape and tint\nGel manicure"), 'photo' => '', 'link' => 'spa'],
        ];
    }

    /** The Wellness template's other pages: about us, packages and offers, and the team. */
    public static function wellnessPages(Restaurant $r): array
    {
        $pics = array_column(self::library($r), 'path');
        [$hero, $pic] = self::wellnessPics($r, $pics);
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $banner = fn (string $k, string $h, string $t, int $i) => $sec('hero', ['kicker' => $k, 'heading' => $h, 'text' => $t, 'photo' => $hero[$i % max(1, count($hero))] ?? $pic($i), 'photos' => [], 'video' => '', 'buttons' => []]);
        $team = \App\Models\SpaResource::where('restaurant_id', $r->id)->where('kind', 'staff')->where('active', true)->orderBy('sort')->get();
        $cta = $sec('cta', ['kicker' => __('Ready when you are'), 'heading' => __('Book a treatment'), 'text' => __('See the free times and book online. It takes a minute.'), 'label' => __('Book now'), 'link' => 'spa', 'photo' => '', 'video' => '']);
        return [
            ['slug' => 'about', 'title' => __('About'), 'nav' => true, 'sections' => [
                $banner(__('About us'), __('A calm place to look after yourself'), __('Who we are, and what a visit feels like.'), 1),
                $sec('feature', ['kicker' => __('Our story'), 'heading' => __('How it began'), 'text' => __("Tell clients how the business started and what you care about most.\n\nA few lines are plenty: who you are, where you trained and why you love the work."), 'photo' => $pic(5), 'side' => 'right', 'label' => '', 'link' => '']),
                $sec('features', ['kicker' => '', 'heading' => '', 'items' => [
                    ['icon' => 'candle', 'title' => __('Calm rooms'), 'text' => __('Soft light, warm beds and quiet music.'), 'photo' => ''],
                    ['icon' => '', 'title' => '', 'text' => '', 'photo' => $pic(6)],
                    ['icon' => 'drop', 'title' => __('Made for you'), 'text' => __('Oils and products chosen for your skin on the day.'), 'photo' => ''],
                    ['icon' => '', 'title' => '', 'text' => '', 'photo' => $pic(7)],
                ]]),
                $sec('feature', ['kicker' => __('Our promise'), 'heading' => __('Unhurried, every time'), 'text' => __('We leave time between clients, so you never feel rushed in or out.'), 'photo' => $pic(8), 'side' => 'left', 'label' => __('See treatments'), 'link' => 'spa']),
                $cta,
            ]],
            ['slug' => 'offers', 'title' => __('Offers'), 'nav' => true, 'sections' => [
                $banner(__('Offers'), __('Packages and offers'), __('Treatments put together, for a better price than booking them apart.'), 2),
                self::spaPackages($r)->isNotEmpty()
                    ? $sec('spapackages', ['kicker' => __('Packages'), 'heading' => __('Choose your time'), 'text' => '', 'count' => 12])
                    : $sec('cards', ['kicker' => __('Packages'), 'heading' => __('Choose your time'), 'text' => '', 'style' => 'prices', 'items' => self::wellnessPackages()]),
                $sec('cta', ['kicker' => __('A lovely present'), 'heading' => __('Give a gift voucher'), 'text' => __('For any treatment or package, sent by email or printed at home.'), 'label' => __('Buy a gift voucher'), 'link' => 'vouchers', 'photo' => $pic(4), 'video' => '']),
                $sec('faq', ['kicker' => __('Good to know'), 'heading' => __('Before your visit'), 'text' => '', 'items' => [
                    ['title' => __('When should I arrive?'), 'text' => __('About ten minutes early, so there is time to settle in and fill in a short form.')],
                    ['title' => __('What should I wear?'), 'text' => __('Whatever is comfortable. We give you a robe, slippers and towels.')],
                    ['title' => __('Can I change or cancel?'), 'text' => __('Yes, up to 24 hours before. Change the time from the email we send you.')],
                    ['title' => __('Do vouchers cover packages?'), 'text' => __('Yes. A voucher’s value can go towards any treatment or package.')],
                ]]),
            ]],
            ['slug' => 'team', 'title' => __('Team'), 'nav' => true, 'sections' => array_values(array_filter([
                $banner(__('The team'), __('The people who look after you'), __('Trained, kind and never in a hurry.'), 0),
                $team->isNotEmpty() ? $sec('cards', ['kicker' => __('Therapists'), 'heading' => __('Meet the team'), 'text' => __('Choose who you’d like when you book, or leave it to us.'), 'style' => 'plain', 'items' => $team->map(fn ($m, $i) => ['title' => $m->name, 'text' => (string) $m->subtitle, 'photo' => $m->photo ?: $pic($i + 2), 'link' => 'spa'])->take(8)->values()->all()]) : null,
                $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
                    ['title' => __('Client name'), 'text' => __('Paste a few words a client wrote about their therapist.'), 'photo' => ''],
                ]]),
                $cta,
            ]))],
        ];
    }

    /** The Patio family's words: the welcome's small line and heading, the story's heading, the second row and the band. */
    private const PATIO_WORDS = [
        'patio' => ['Welcome to :name', 'Good food and a warm welcome', 'Enjoy something special', 'Private dining', 'Book your table'],
        'patiofine' => ['Welcome to', ':name', 'An evening to remember', 'The chef’s table', 'Reserve your table'],
        'seafood' => ['From the coast', 'Fresh from the sea to your table', 'Fresh and local', 'Our story', 'Book a table by the sea'],
        'steakhouse' => ['Since day one', 'An extraordinary dining experience', 'A proper steakhouse', 'Dry-aged beef', 'Book your table'],
        'teahouse' => ['Enjoy each bite', 'Food from the heart, made with love', 'Come and meet us', 'Afternoon tea', 'Book afternoon tea'],
        'sushi' => ['Welcome to :name', 'Contemporary Japanese cooking', 'A careful take on tradition', 'Made at the counter', 'Book a table'],
        'patisserie' => ['Baked fresh every morning', 'Start your day with something sweet', 'Welcome to :name', 'Cakes for every occasion', 'Order a cake'],
        'pub' => ['Welcome to', ':name', 'About us', 'Drinks and good company', 'Book a table'],
        'coffee' => ['Coffee passion', 'Today’s good mood is brought to you by coffee', 'À la carte', 'Baked here', 'Visit us'],
        'pizzeria' => ['Welcome to', ':name', 'Pizza from the oven', 'Made with care', 'Order now'],
        'casual' => ['Welcome to', ':name', 'Good food, every day', 'Breakfast and brunch', 'Book a table'],
        'elegant' => ['Welcome to :name', 'Refined food in a beautiful room', 'Our philosophy', 'Seasonal tasting menu', 'Reserve your table'],
        'velvet' => ['Welcome to :name', 'Cooking with care, served with grace', 'Made by hand, every day', 'An evening worth dressing for', 'Reserve your table'],
        'noir' => ['Welcome to :name', 'Dinner, done beautifully', 'Our kitchen', 'Signature dishes', 'Book your evening'],
        'archway' => ['Welcome to :name', 'Come in and stay a while', 'Our story', 'Wine and the bar', 'Book a table'],
        'gallery' => ['Welcome to :name', 'Long lunches and late dinners', 'About us', 'Lunch, dinner and late evenings', 'Reserve a table'],
    ];

    /** The Patio family: a welcome, the story, the menu, a strip of photos, a second row, a photo band, guests' words and the map. */
    private static function patioLayout(Restaurant $r, array $pics, \Closure $sec, string $template): array
    {
        $w = array_map(fn ($x) => __($x, ['name' => $r->name]), self::PATIO_WORDS[$template] ?? self::PATIO_WORDS['patio']);
        $w = array_map(fn ($x) => str_replace(':name', $r->name, $x), $w);
        $fp = array_values(array_filter($pics, fn ($x) => str_starts_with($x, 'menu/') || str_starts_with($x, 'shop/')));
        // A template demo's own photos (demo_photos) come before the dishes' photos.
        $fp = array_values(array_unique(array_merge(array_values(array_intersect((array) request()->attributes->get('demo_pics', []), $pics)), $fp)));
        $all = array_values(array_unique(array_merge(array_values(array_diff($pics, $fp)), $fp)));
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
        $used = [];
        $take = function (array $want = []) use (&$used, $all) {
            foreach (array_merge($want, $all) as $x) {
                if ($x !== '' && ! in_array($x, $used, true)) { $used[] = $x; return $x; }
            }
            return $all[0] ?? '';
        };
        $book = $r->takesTables();
        $order = self::has($r, 'ordering');
        $shop = self::has($r, 'shop');
        $main = $book ? 'book' : ($order ? 'order' : ($shop ? 'shop' : 'menu'));
        $hasMenu = $r->menus()->where('visible', true)->where('kind', '!=', 'products')->exists();
        $out = [
            $sec('hero', ['kicker' => $w[0], 'heading' => $w[1], 'text' => '', 'photo' => $take([$hero[0] ?? '']), 'photos' => [], 'video' => '', 'buttons' => array_values(array_unique(array_filter([$hasMenu ? 'menu' : null, $main])))]),
            $sec('feature', ['kicker' => __('Our story'), 'heading' => $w[2], 'text' => __("Tell guests who you are and what you love to make: where the food comes from, the room and the people.\n\nA few warm lines are plenty."), 'photo' => $take($fp), 'side' => 'right', 'label' => __('Discover more'), 'link' => $hasMenu ? 'menu' : 'contact']),
        ];
        if ($hasMenu) {
            $out[] = $sec('menu', ['kicker' => __('From the kitchen'), 'heading' => $template === 'coffee' ? __('À la carte') : __('On the menu'), 'text' => '', 'count' => 6, 'photos' => []]);
        }
        if ($shop) {
            $out[] = $sec('products', ['kicker' => __('Order online'), 'heading' => __('From our shop'), 'text' => '', 'count' => 5]);
        }
        $out[] = $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => [$take($fp), $take($fp), $take($fp), $take()], 'layout' => 'strip']);
        $out[] = $sec('feature', ['kicker' => __('Something special'), 'heading' => $w[3], 'text' => __('Say what guests come back for, or what to book for a celebration. Keep it short and tempting.'), 'photo' => $take($fp), 'side' => 'left', 'label' => self::label($r, $main), 'link' => $main]);
        $out[] = $sec('cta', ['kicker' => __('We’d love to see you'), 'heading' => $w[4], 'text' => '', 'label' => self::label($r, $main), 'link' => $main, 'photo' => $take(), 'video' => '']);
        if ($book) {
            $out[] = $sec('booking', ['kicker' => '', 'heading' => __('Book a table'), 'text' => '', 'photo' => '', 'style' => 'bar']);
        }
        $out[] = $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
            ['title' => __('Guest name (example)'), 'text' => __('Paste a few words a guest wrote about their visit.'), 'photo' => ''],
            ['title' => __('Guest name (example)'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => ''],
        ]]);
        if ($r->allows('vouchers')) {
            $out[] = $sec('vouchers', ['kicker' => __('The perfect present'), 'heading' => __('Gift vouchers'), 'text' => __('Sent by email, or printed at home.'), 'style' => 'row']);
        }
        $out[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
        return $out;
    }

    /** Fine dining (grand) and Dining room (classic): the welcome, the story, the menu, photo bands, guests' words and the map. */
    private static function grandLayout(Restaurant $r, array $pics, \Closure $sec, string $template): array
    {
        $fp = array_values(array_filter($pics, fn ($x) => str_starts_with($x, 'menu/')));
        $fp = array_values(array_unique(array_merge(array_values(array_intersect((array) request()->attributes->get('demo_pics', []), $pics)), $fp)));
        $all = array_values(array_unique(array_merge(array_values(array_diff($pics, $fp)), $fp)));
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
        $used = [];
        $take = function (array $want = []) use (&$used, $all) {
            foreach (array_merge($want, $all) as $x) {
                if ($x !== '' && ! in_array($x, $used, true)) { $used[] = $x; return $x; }
            }
            return $all[0] ?? '';
        };
        $hours = trim(self::hoursLines($r));
        $addr = trim(implode(', ', array_filter([$r->address, $r->town, $r->postcode])));
        $quotes = $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
            ['title' => __('Guest name (example)'), 'text' => __('Paste a few words a guest wrote about their evening with you.'), 'photo' => ''],
            ['title' => __('Guest name (example)'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => ''],
        ]]);
        if ($template === 'grand') {
            $out = [
                $sec('hero', ['kicker' => '', 'heading' => __('A table for every occasion'), 'text' => '', 'photo' => $take([$hero[0] ?? '']), 'photos' => [], 'video' => '', 'buttons' => []]),
                $sec('feature', ['kicker' => __('Welcome to :v1', ['v1' => $r->name]), 'heading' => __('Cooked with care'), 'text' => __("Tell guests what dinner here is like: the room, the kitchen and the people who look after them.\n\nSay what you cook and where it comes from, and what makes an evening here one to remember."), 'photo' => $take($fp), 'side' => 'right', 'label' => __('See the menu'), 'link' => 'menu']),
                $sec('feature', ['kicker' => __('Visit us'), 'heading' => __('Opening hours'), 'text' => trim($addr . ($addr && $hours ? "\n\n" : '') . $hours), 'photo' => $take($fp), 'side' => 'left', 'label' => __('Book a table'), 'link' => 'book']),
                $sec('menu', ['kicker' => '', 'heading' => __('The menu'), 'text' => __('Cooked to order from what’s best each week. Vegan, vegetarian and gluten-free marked.'), 'count' => 6, 'photos' => []]),
                $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => [$take($fp), $take(), $take($fp)], 'layout' => 'strip']),
                $sec('cta', ['kicker' => '', 'heading' => __('The restaurant'), 'text' => __('Private dining, celebrations and long lunches. Tell us what you have in mind and we’ll set the table.'), 'label' => __('Book a table'), 'link' => 'book', 'photo' => $take(), 'video' => '']),
                $quotes,
            ];
        } else {
            $out = [
                $sec('hero', ['kicker' => __('Welcome to'), 'heading' => $r->name, 'text' => '', 'photo' => $take([$hero[0] ?? '']), 'photos' => [], 'video' => '', 'buttons' => ['book']]),
                $sec('text', ['kicker' => '', 'heading' => __('Cooking is how we say welcome'), 'text' => __('Tell guests who cooks here and why: the dishes you grew up with, the places you learned and the food you love to share. A few warm lines are plenty.')]),
                $sec('feature', ['kicker' => __('Discover'), 'heading' => __('Our story'), 'text' => __('How the restaurant began, the room, the people, and what guests come back for.'), 'photo' => $take($fp), 'side' => 'left', 'label' => __('About us'), 'link' => 'contact']),
                $sec('cta', ['kicker' => __('From the kitchen'), 'heading' => __('The menu'), 'text' => '', 'label' => __('See the menu'), 'link' => 'menu', 'photo' => $take($fp), 'video' => '']),
                $sec('menu', ['kicker' => __('Favourites'), 'heading' => __('What guests order'), 'text' => '', 'count' => 6, 'photos' => []]),
                $sec('cta', ['kicker' => __('Something to celebrate?'), 'heading' => __('Bring everyone'), 'text' => '', 'label' => __('Book a table'), 'link' => 'book', 'photo' => $take(), 'video' => '']),
                $sec('feature', ['kicker' => __('Made here'), 'heading' => __('Signature dishes'), 'text' => __('Name two or three dishes guests travel for, and say what makes each one special.'), 'photo' => $take($fp), 'side' => 'right', 'label' => __('See the menu'), 'link' => 'menu']),
                $quotes,
            ];
        }
        if ($r->allows('vouchers')) {
            $out[] = $sec('vouchers', ['kicker' => __('The perfect present'), 'heading' => __('Gift vouchers'), 'text' => __('A meal out, sent by email.'), 'style' => 'row']);
        }
        $out[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
        return $out;
    }

    /** Brasserie: a dark photo welcome, the story beside a photo, opening times over a photo, three reasons, dishes, booking, events, guests' words. */
    private static function brasserieLayout(Restaurant $r, array $pics, \Closure $sec): array
    {
        $fp = array_values(array_filter($pics, fn ($x) => str_starts_with($x, 'menu/')));
        $fp = array_values(array_unique(array_merge(array_values(array_intersect((array) request()->attributes->get('demo_pics', []), $pics)), $fp)));
        $all = array_values(array_unique(array_merge(array_values(array_diff($pics, $fp)), $fp)));
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
        $used = [];
        $take = function (array $want = []) use (&$used, $all) {
            foreach (array_merge($want, $all) as $x) {
                if ($x !== '' && ! in_array($x, $used, true)) { $used[] = $x; return $x; }
            }
            return $all[0] ?? '';
        };
        $out = [
            $sec('hero', ['kicker' => __('Good food and a warm welcome'), 'heading' => __('Welcome to :v1', ['v1' => $r->name]), 'text' => '', 'photo' => $take([$hero[0] ?? '']), 'photos' => [], 'video' => '', 'buttons' => ['menu']]),
            $sec('feature', ['kicker' => __('Our story'), 'heading' => __('A few words about us'), 'text' => __("Tell guests how the restaurant began, who cooks and what you love to serve.\n\nA few lines are plenty: where the food comes from, what the room feels like and what to order first."), 'photo' => $take($fp), 'side' => 'right', 'label' => __('Explore our menu'), 'link' => 'menu']),
            $sec('hours', ['heading' => __('Opening hours'), 'lines' => self::hoursLines($r), 'photo' => $take()]),
            $sec('cards', ['kicker' => __('Why people choose us'), 'heading' => __('Good food, done properly'), 'text' => '', 'items' => [
                ['icon' => '', 'title' => __('A fresh menu every day'), 'text' => __('Cooked from scratch'), 'photo' => $take($fp), 'link' => 'menu'],
                ['icon' => '', 'title' => __('Local, seasonal produce'), 'text' => __('From farms close by'), 'photo' => $take($fp), 'link' => 'menu'],
                ['icon' => '', 'title' => __('Cooks who care'), 'text' => __('Made to order'), 'photo' => $take($fp), 'link' => 'menu'],
            ]]),
            $sec('menu', ['kicker' => __('From the kitchen'), 'heading' => __('House favourites'), 'text' => '', 'count' => 6, 'photos' => []]),
            $sec('booking', ['kicker' => __('Reservations'), 'heading' => __('Book a table'), 'text' => '', 'photo' => '', 'style' => 'bar']),
        ];
        if ($r->allows('events') && $r->events()->where('published', true)->where('starts_at', '>', $r->wallNow())->exists()) {
            $out[] = $sec('events', ['heading' => __('Upcoming events'), 'text' => __('Tasting evenings, live music and special menus.')]);
        }
        $out[] = $sec('quotes', ['heading' => __('What guests say'), 'photo' => '', 'style' => 'cards', 'items' => [
            ['title' => __('Guest name (example)'), 'text' => __('Paste a few words a guest wrote about their meal.'), 'photo' => '', 'link' => ''],
            ['title' => __('Guest name (example)'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => '', 'link' => ''],
            ['title' => __('Guest name (example)'), 'text' => __('A third review, about the food, the room or the welcome.'), 'photo' => '', 'link' => ''],
        ]]);
        if ($r->allows('vouchers')) {
            $out[] = $sec('vouchers', ['kicker' => __('The perfect present'), 'heading' => __('Gift vouchers'), 'text' => __('A meal out, sent by email.'), 'style' => 'row']);
        }
        $out[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
        return $out;
    }

    /** The photos of a place to stay, sorted: rooms', food's, the others, the spa's, and the banner's. */
    private static function countryPics(Restaurant $r, array $pics): array
    {
        $typePics = self::stayTypes($r)->get()->flatMap(fn ($t) => (array) $t->photos)->all();
        $rp = array_values(array_intersect($typePics, $pics)) ?: array_values(array_filter($pics, fn ($x) => str_starts_with($x, 'stays/')));
        $fp = array_values(array_filter($pics, fn ($x) => str_starts_with($x, 'menu/')));
        $fp = array_values(array_unique(array_merge(array_values(array_intersect((array) request()->attributes->get('demo_pics', []), $pics)), $fp)));
        $op = array_values(array_diff($pics, $rp, $fp));
        $rp = $rp ?: $pics; $fp = $fp ?: $pics; $op = $op ?: $pics;
        $spa = (string) (((array) ($r->setting('leisure_photos') ?: []))['spa'] ?? '');
        $spa = in_array($spa, $pics, true) ? $spa : (collect($op)->first(fn ($x) => str_contains($x, 'spa') || str_contains($x, 'leisure')) ?? ($op[0] ?? ($rp[1] ?? '')));
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
        $at = fn (array $a) => fn (int $i) => $a ? $a[$i % count($a)] : '';
        return ['room' => $at($rp), 'food' => $at($fp), 'other' => $at($op), 'spa' => $spa, 'hero' => $hero ?: array_slice($rp, 0, 1), 'all' => array_values(array_unique(array_merge($rp, $op, $fp)))];
    }

    /** Country house: a full-screen welcome, then white cards of photo and words, a strip of photos, an offer band, guests' words and the map. */
    private static function countryLayout(Restaurant $r, array $pics, \Closure $sec): array
    {
        $p = self::countryPics($r, $pics);
        // Each card its own photo: the first of those suggested not used yet, or else any not used yet.
        $used = [];
        $take = function (array $want) use (&$used, $p) {
            foreach (array_merge($want, $p['all']) as $x) {
                if ($x !== '' && ! in_array($x, $used, true)) { $used[] = $x; return $x; }
            }
            return $want[0] ?? '';
        };
        $food = $r->takesTables() || $r->menus()->where('visible', true)->exists();
        $spa = self::has($r, 'leisure');
        $out = [
            $sec('hero', ['kicker' => '', 'heading' => $r->name, 'text' => $r->town ? __('A country house in :v1', ['v1' => $r->town]) : __('A country house to stay, eat and unwind'), 'photo' => $take([$p['hero'][0] ?? $p['room'](0)]), 'photos' => [], 'video' => '', 'buttons' => []]),
            $sec('feature', ['kicker' => __('Welcome'), 'heading' => __('Discover the house'), 'text' => __("Tell guests about the house: how old it is, the gardens, the views and what makes it feel like home.\n\nA few lines are plenty. The rest of the page shows the rooms, the food and what’s on."), 'photo' => $take([$p['other'](0), $p['room'](2)]), 'side' => 'left', 'label' => __('Know more'), 'link' => '/discover']),
            $sec('feature', ['kicker' => __('Sleep well'), 'heading' => self::placesWord($r), 'text' => __("Each room is different, with its own view. Choose your dates to see which are free and the price for your stay."), 'photo' => $take([$p['room'](0), $p['room'](1)]), 'side' => 'right', 'label' => __('View rooms'), 'link' => 'stay']),
        ];
        if ($food) {
            $out[] = $sec('feature', ['kicker' => __('Eat and drink'), 'heading' => __('Food'), 'text' => __("Breakfast, lunch and dinner, cooked with what’s in season from farms close by.\n\nOpen to guests and visitors. Book a table online."), 'photo' => $take([$p['food'](0), $p['food'](1)]), 'side' => 'left', 'label' => __('See the menu'), 'link' => 'menu']);
        }
        if ($spa) {
            $out[] = $sec('feature', ['kicker' => __('Time to unwind'), 'heading' => __('Spa'), 'text' => __('Treatments, a pool and quiet rooms. Book a treatment or a spa day, for yourself or as a gift.'), 'photo' => $take([$p['spa']]), 'side' => 'right', 'label' => __('Know more'), 'link' => 'spa']);
        }
        $out[] = $sec('feature', ['kicker' => __('What’s on'), 'heading' => __('Events'), 'text' => __('Supper clubs, wine tastings, weddings and walks. See what’s coming up and book your place.'), 'photo' => $take([$p['food'](1), $p['other'](1)]), 'side' => $spa ? 'left' : 'right', 'label' => __('Know more'), 'link' => '/happenings']);
        $out[] = $sec('gallery', ['kicker' => __('A look around'), 'heading' => __('Pics'), 'photos' => [$take([]), $take([]), $take([])], 'layout' => 'strip']);
        if (self::has($r, 'packages')) {
            $out[] = $sec('cta', ['kicker' => __('Our offers'), 'heading' => __('Breaks with everything in one price'), 'text' => __('A room, dinner and breakfast, and the odd treat. Choose a break, then your dates.'), 'label' => __('Book it now'), 'link' => 'packages', 'photo' => $take([$p['other'](2)]), 'video' => '']);
        } else {
            $out[] = $sec('cta', ['kicker' => __('Stay with us'), 'heading' => __('Find your dates'), 'text' => __('See which rooms are free and book online in a minute.'), 'label' => __('Book it now'), 'link' => 'stay', 'photo' => $take([$p['other'](2)]), 'video' => '']);
        }
        $out[] = $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
            ['title' => __('Guest name (example)'), 'text' => __('Paste a few words a guest wrote about their stay.'), 'photo' => ''],
            ['title' => __('Guest name (example)'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => ''],
        ]]);
        $out[] = $sec('contact', ['heading' => __('Location'), 'text' => __('How to find us, with parking at the house.'), 'map' => true, 'photo' => '']);
        return $out;
    }

    /** The Country house template's own pages: discover (about the house) and events. */
    public static function countryPages(Restaurant $r): array
    {
        $p = self::countryPics($r, array_column(self::library($r), 'path'));
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $banner = fn (string $h, string $t, string $photo) => $sec('hero', ['kicker' => '', 'heading' => $h, 'text' => $t, 'photo' => $photo, 'photos' => [], 'video' => '', 'buttons' => []]);
        return [
            ['slug' => 'discover', 'title' => __('Discover'), 'nav' => true, 'sections' => [
                $banner(__('Discover'), __('The house, the gardens and the people'), $p['other'](3)),
                $sec('feature', ['kicker' => __('Our story'), 'heading' => __('A house with a history'), 'text' => __("Tell guests how the house came to be, who has lived here and how it became a place to stay.\n\nKeep it short and warm: a few lines about the building and a few about you."), 'photo' => $p['other'](0), 'side' => 'left', 'label' => '', 'link' => '']),
                $sec('feature', ['kicker' => __('Outside'), 'heading' => __('Gardens and walks'), 'text' => __('Say what guests can do without getting in the car: the gardens, a walk from the door, a pub nearby.'), 'photo' => $p['other'](1), 'side' => 'right', 'label' => __('View rooms'), 'link' => 'stay']),
                $sec('gallery', ['kicker' => __('A look around'), 'heading' => __('Pics'), 'photos' => array_slice($p['all'], 5, 3), 'layout' => 'strip']),
                $sec('contact', ['heading' => __('Location'), 'text' => __('How to find us, with parking at the house.'), 'map' => true, 'photo' => '']),
            ]],
            ['slug' => 'happenings', 'title' => __('Events'), 'nav' => true, 'sections' => [
                $banner(__('Events'), __('What’s coming up at the house'), $p['other'](4)),
                $sec('events', ['heading' => __('What’s on'), 'text' => __('Choose an event to see the details and book your place.')]),
                $sec('feature', ['kicker' => __('Private events'), 'heading' => __('Weddings and parties'), 'text' => __('The whole house for your day: rooms for your guests, a dinner to remember and the gardens for photos. Tell us what you have in mind.'), 'photo' => $p['other'](5), 'side' => 'left', 'label' => __('Get in touch'), 'link' => 'contact']),
            ]],
        ];
    }

    /** Maker's shop: the welcome, the shop's categories, popular products, classes, guests' words and the map. */
    private static function makerLayout(Restaurant $r, array $pics, \Closure $sec): array
    {
        $all = self::summitPics($r, $pics);
        $pic = fn (int $i) => $all ? $all[$i % count($all)] : '';
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
        $shop = self::has($r, 'shop');
        $ev = self::has($r, 'events');
        $out = [$sec('hero', ['kicker' => '', 'heading' => __('Handmade pottery for every day'), 'text' => __('Mugs, bowls, plates and pots, thrown and glazed by hand in our studio. Or come and make your own at a class.'), 'photo' => $hero[0] ?? $pic(0), 'photos' => [], 'video' => '', 'buttons' => array_values(array_filter([$shop ? 'shop' : null, $ev ? 'events' : null]))])];
        if ($shop) {
            $out[] = $sec('shopcats', ['kicker' => '', 'heading' => '']);
            $out[] = $sec('products', ['kicker' => '', 'heading' => __('Popular this week'), 'text' => __('The pieces people are loving right now.'), 'count' => 8]);
        }
        $out[] = $sec('feature', ['kicker' => __('Pottery classes'), 'heading' => __('Get your hands in the clay'), 'text' => __("Try the wheel for an evening, or learn properly over six weeks. Everything is included: clay, tools, glazes and firing, and we post your pieces to you once they’re out of the kiln.\n\nGroups of up to eight, so there’s always someone on hand to help."), 'photo' => $pic(1), 'side' => 'left', 'label' => $ev ? self::label($r, 'events') : __('Get in touch'), 'link' => $ev ? 'events' : 'contact']);
        if ($ev) {
            $out[] = $sec('tickets', ['kicker' => '', 'heading' => __('Coming up in the studio'), 'text' => __('Book a place online. Gift vouchers work for classes too.'), 'photo' => '']);
        }
        if (count($all) >= 3) {
            $out[] = $sec('gallery', ['kicker' => '', 'heading' => __('From the studio'), 'photos' => array_slice(array_merge(array_slice($all, 2), $all), 0, 4), 'layout' => 'strip']);
        }
        $out[] = $sec('quotes', ['heading' => __('What customers say'), 'photo' => in_array($qp = (string) $r->setting('quotes_photo'), $pics, true) ? $qp : '', 'style' => 'rotate', 'items' => [
            ['title' => __('Customer name (example)'), 'text' => __('Paste a few words a customer wrote about their order or their class.'), 'photo' => ''],
            ['title' => __('Customer name (example)'), 'text' => __('Another customer’s words, with their permission.'), 'photo' => ''],
        ]]);
        if ($r->allows('vouchers')) {
            $out[] = $sec('vouchers', ['kicker' => __('A present they’ll use every day'), 'heading' => __('Gift vouchers'), 'text' => __('For the shop or a class. Sent by email, or printed at home.'), 'style' => 'row']);
        }
        $out[] = $sec('newsletter', ['kicker' => __('Stay in touch'), 'heading' => __('New pieces and class dates by email'), 'text' => __('Now and then, never too often.')]);
        $out[] = $sec('contact', ['heading' => __('Visit the studio'), 'text' => '', 'map' => true, 'photo' => '']);
        return $out;
    }

    /** The photo for a page's banner (Pâtisserie, Maker's shop): a different one for each page, from the template demo's
     *  photos first. Maker's shop picks by what's in the photo where it can: pottery on a table for the shop, a class for classes. */
    public static function pageBannerPic(Restaurant $r, string $template, string $key): string
    {
        // Scenery photos chosen for banners: a different one for each page.
        if (! in_array($template, ['pottery', 'patisserie'], true) && ($land = self::scenery($r))) {
            $at = ['stay' => 6, 'vouchers' => 2, 'contact' => 1, 'account' => 3, 'packages' => 5, 'events' => 0, 'spa' => 4, 'menu' => 4, 'book' => 4, 'order' => 4, 'shop' => 2, 'groups' => 5][$key] ?? 4;
            return $land[$at % count($land)];
        }
        $pp = self::summitPics($r, array_column(self::library($r), 'path'));
        if (! $pp) {
            return '';
        }
        if ($template === 'pottery') {
            $want = ['shop' => 'banner-tableware', 'events' => 'beginners-wheel-course', 'vouchers' => 'glazing-workshop', 'groups' => 'kids-clay-club', 'contact' => 'hand-building-planter', 'account' => 'wheel-throwing-taster'][$key] ?? null;
            foreach ($want ? $pp : [] as $p) {
                if (str_contains($p, $want)) {
                    return $p;
                }
            }
        }
        $at = ['menu' => 2, 'book' => 3, 'shop' => 4, 'order' => 5, 'vouchers' => 6, 'groups' => 7, 'contact' => 8, 'events' => 9, 'account' => 10][$key] ?? 1;
        return $pp[$at % count($pp)];
    }

    /** Pâtisserie (and other cafés and restaurants): an About us page, photos from the template demo first. */
    public static function aboutPage(Restaurant $r): array
    {
        $lib = array_column(self::library($r), 'path');
        $all = self::summitPics($r, $lib);
        $pic = fn (int $i) => $all ? $all[$i % count($all)] : '';
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $main = $r->takesTables() ? 'book' : (self::has($r, 'shop') ? 'shop' : 'contact');
        $out = [
            $sec('hero', ['kicker' => '', 'heading' => __('About us'), 'text' => __('Baked by hand, every morning'), 'photo' => $pic(1), 'photos' => [], 'video' => '', 'buttons' => []]),
            $sec('feature', ['kicker' => __('Our story'), 'heading' => __('How it all began'), 'text' => __("Tell guests who you are, how the business started and what you love to make.\n\nA few honest lines are better than many."), 'photo' => $pic(2), 'side' => 'right', 'label' => '', 'link' => '']),
            $sec('feature', ['kicker' => __('In the kitchen'), 'heading' => __('Made the slow way'), 'text' => __('Say how you work: the butter, flour and fruit you use, the things you make by hand, and what changes with the seasons.'), 'photo' => $pic(3), 'side' => 'left', 'label' => self::offers($r, 'menu') ? __('See the menu') : '', 'link' => self::offers($r, 'menu') ? 'menu' : '']),
        ];
        if (($hl = self::hoursLines($r)) !== '') {
            $out[] = $sec('hours', ['heading' => __('Opening times'), 'lines' => $hl, 'photo' => '']);
        }
        $out[] = $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
            ['title' => __('Guest name (example)'), 'text' => __('Paste a few words a guest wrote about their visit.'), 'photo' => ''],
            ['title' => __('Guest name (example)'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => ''],
        ]]);
        $out[] = $sec('cta', ['kicker' => __('We’d love to see you'), 'heading' => self::label($r, $main), 'text' => '', 'label' => self::label($r, $main), 'link' => $main, 'photo' => $pic(4), 'video' => '']);
        return ['slug' => 'about', 'title' => __('About us'), 'nav' => true, 'sections' => $out];
    }

    /** Maker's shop: a Classes page and an About page. */
    public static function makerPages(Restaurant $r): array
    {
        $lib = array_column(self::library($r), 'path');
        $all = self::summitPics($r, $lib);
        $pic = fn (int $i) => $all ? $all[$i % count($all)] : '';
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $banner = fn (string $h, string $t, string $photo) => $sec('hero', ['kicker' => '', 'heading' => $h, 'text' => $t, 'photo' => $photo, 'photos' => [], 'video' => '', 'buttons' => []]);
        $pages = [];
        if (self::has($r, 'events')) {
            $pages[] = ['slug' => 'classes', 'title' => __('Classes'), 'nav' => true, 'sections' => [
                $banner(__('Pottery classes'), __('For complete beginners and for the already hooked'), $pic(1)),
                $sec('feature', ['kicker' => __('How it works'), 'heading' => __('Everything’s included'), 'text' => __("Clay, tools, aprons, glazes and two firings are all in the price. Wear clothes you don’t mind getting muddy.\n\nYour pieces dry for a week, then we fire and glaze them. Collect them from the studio, or we’ll post them to you."), 'photo' => $pic(2), 'side' => 'right', 'label' => '', 'link' => '']),
                $sec('schedule', ['kicker' => '', 'heading' => __('Class timetable'), 'text' => __('Choose a day to see the classes.')]),
                $sec('tickets', ['kicker' => '', 'heading' => __('Book a place'), 'text' => __('Groups of up to eight. Gift vouchers work for classes too.'), 'photo' => $pic(3)]),
                $sec('faq', ['kicker' => '', 'heading' => __('Questions'), 'text' => '', 'items' => [
                    ['title' => __('I’ve never done this before. Is that all right?'), 'text' => __('Most people haven’t. The taster and beginners’ classes start from nothing.')],
                    ['title' => __('How old do you need to be?'), 'text' => __('Sixteen for adult classes. Kids’ clay club is for ages 7 to 12.')],
                    ['title' => __('Can I book the studio for a party?'), 'text' => __('Yes: birthdays, hen parties and team days for up to twelve. Send us a message with your date.')],
                ]]),
            ]];
        }
        $pages[] = ['slug' => 'about', 'title' => __('About'), 'nav' => true, 'sections' => [
            $banner(__('About the studio'), __('Made by hand, a few at a time'), $pic(4)),
            $sec('feature', ['kicker' => __('Our story'), 'heading' => __('Clay, a wheel and a kiln'), 'text' => __("Tell customers how the studio started, who makes the pieces and what you love about working with clay.\n\nA few honest lines are better than many."), 'photo' => $pic(5), 'side' => 'left', 'label' => self::has($r, 'shop') ? __('Shop the collection') : '', 'link' => self::has($r, 'shop') ? 'shop' : '']),
            $sec('contact', ['heading' => __('Visit the studio'), 'text' => __('The shop is open when we are. Classes run in the studio at the back.'), 'map' => true, 'photo' => '']),
        ]];
        return $pages;
    }

    /** Conference & events: photos from the template demo first, then the rest. */
    private static function summitPics(Restaurant $r, array $pics): array
    {
        return array_values(array_unique(array_merge(array_values(array_intersect((array) request()->attributes->get('demo_pics', []), $pics)), $pics)));
    }

    /** Conference & events: the welcome, a strip of photos, coming events, rooms to hire, why us, a photo wall,
     *  the schedule, a countdown, tickets, guests' words and the map. */
    private static function summitLayout(Restaurant $r, array $pics, \Closure $sec): array
    {
        $all = self::summitPics($r, $pics);
        $pic = fn (int $i) => $all ? $all[$i % count($all)] : '';
        $hero = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
        $ev = self::has($r, 'events');
        $fn = self::has($r, 'functions');
        $out = [$sec('hero', ['kicker' => __('Conferences, meetings and events'), 'heading' => __('Where ideas come together'), 'text' => __('Conferences, workshops and celebrations in rooms for ten to three hundred. Book a ticket for what’s on, or plan your own event with us.'), 'photo' => $hero[0] ?? $pic(0), 'photos' => [], 'video' => '', 'buttons' => array_values(array_filter([$ev ? 'events' : null, 'groups']))])];
        $out[] = $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => [$pic(1), $pic(2), $pic(3), $pic(4), $pic(5)], 'layout' => 'strip']);
        if ($ev) {
            $out[] = $sec('events', ['heading' => __('Coming up'), 'text' => __('Talks, workshops and evenings to book a place at.')]);
        }
        if ($fn) {
            $out[] = $sec('spaces', ['kicker' => __('Plan your event'), 'heading' => __('Our spaces'), 'text' => __('From a boardroom for twelve to a hall for three hundred. Tell us about your event and we’ll send a proposal.')]);
        }
        $out[] = $sec('cards', ['kicker' => '', 'heading' => __('Why meet with us'), 'text' => __('Everything in one place, with one team looking after you from the first call to the last guest.'), 'style' => 'plain', 'items' => [
            ['photo' => '', 'title' => __('Rooms that change'), 'text' => __('Theatre, classroom, boardroom or banquet: each room is set the way your day needs.'), 'link' => ''],
            ['photo' => '', 'title' => __('Food and drink'), 'text' => __('Coffee on arrival, lunches, dinners and drinks receptions, made in our own kitchen.'), 'link' => ''],
            ['photo' => '', 'title' => __('Sound and screens'), 'text' => __('Screens, microphones and fast wifi in every room, with a technician on hand.'), 'link' => ''],
            ['photo' => '', 'title' => __('A team on the day'), 'text' => __('An event manager who knows your plan and keeps everything running on time.'), 'link' => ''],
        ]]);
        $out[] = $sec('gallery', ['kicker' => '', 'heading' => __('Moments from past events'), 'photos' => array_slice(array_merge(array_slice($all, 6), $all), 0, 8), 'layout' => 'grid']);
        if ($ev) {
            $out[] = $sec('schedule', ['kicker' => '', 'heading' => __('Event schedule'), 'text' => __('Choose a day to see what’s on.')]);
            $out[] = $sec('countdown', ['kicker' => __('Next up'), 'heading' => __('Our next event'), 'photo' => $pic(6)]);
            $out[] = $sec('tickets', ['kicker' => '', 'heading' => __('Tickets'), 'text' => __('Book online in a minute. Your tickets arrive by email.'), 'photo' => $pic(7)]);
        }
        $out[] = $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
            ['title' => __('Event organiser (example)'), 'text' => __('Paste a few words a client wrote about their event.'), 'photo' => ''],
            ['title' => __('Delegate (example)'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => ''],
        ]]);
        $out[] = $sec('newsletter', ['kicker' => __('Stay in the loop'), 'heading' => __('New events by email'), 'text' => __('Now and then, never too often.')]);
        $out[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
        return $out;
    }

    /** Conference & events: About, Spaces (with the enquiry form), Schedule and Gallery pages. */
    public static function summitPages(Restaurant $r): array
    {
        $lib = array_column(self::library($r), 'path');
        $all = self::summitPics($r, $lib);
        $pic = fn (int $i) => $all ? $all[$i % count($all)] : '';
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $banner = fn (string $h, string $t, string $photo) => $sec('hero', ['kicker' => '', 'heading' => $h, 'text' => $t, 'photo' => $photo, 'photos' => [], 'video' => '', 'buttons' => []]);
        $pages = [['slug' => 'about', 'title' => __('About'), 'nav' => true, 'sections' => [
            $banner(__('About us'), __('A home for conferences, meetings and celebrations'), $pic(2)),
            $sec('feature', ['kicker' => __('Our story'), 'heading' => __('Built for bringing people together'), 'text' => __("Tell organisers about the building, how it became an events venue and what makes it easy to work with you.\n\nKeep it short: a few lines about the place and a few about the team."), 'photo' => $pic(3), 'side' => 'right', 'label' => __('Plan your event'), 'link' => 'groups']),
            $sec('cards', ['kicker' => '', 'heading' => __('What we do'), 'text' => '', 'style' => 'plain', 'items' => [
                ['photo' => '', 'title' => __('Conferences'), 'text' => __('One day or three, with breakout rooms, exhibitors and dinner.'), 'link' => ''],
                ['photo' => '', 'title' => __('Meetings'), 'text' => __('Boardrooms by the hour or the day, with coffee and lunch.'), 'link' => ''],
                ['photo' => '', 'title' => __('Workshops'), 'text' => __('Classroom rooms with screens, flip charts and fast wifi.'), 'link' => ''],
                ['photo' => '', 'title' => __('Celebrations'), 'text' => __('Awards nights, parties and dinners for up to three hundred.'), 'link' => ''],
            ]]),
            $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
                ['title' => __('Event organiser (example)'), 'text' => __('Paste a few words a client wrote about their event.'), 'photo' => ''],
            ]]),
        ]]];
        if (self::has($r, 'functions')) {
            $pages[] = ['slug' => 'spaces', 'title' => __('Spaces'), 'nav' => true, 'sections' => [
                $banner(__('Our spaces'), __('Rooms for ten to three hundred'), $pic(1)),
                $sec('spaces', ['kicker' => __('Plan your event'), 'heading' => __('Choose a room'), 'text' => __('How many each room holds in each layout, and what it costs to hire.')]),
                $sec('groups', ['kicker' => __('Tell us about your event'), 'heading' => __('Ask for a proposal'), 'text' => __('Your date, how many people and what you have in mind. We’ll reply with ideas and prices.')]),
            ]];
        }
        if (self::has($r, 'events')) {
            $pages[] = ['slug' => 'schedule', 'title' => __('Schedule'), 'nav' => true, 'sections' => [
                $banner(__('Schedule'), __('Everything coming up, day by day'), $pic(4)),
                $sec('schedule', ['kicker' => '', 'heading' => __('Event schedule'), 'text' => __('Choose a day to see what’s on.')]),
                $sec('tickets', ['kicker' => '', 'heading' => __('Tickets'), 'text' => __('Book online in a minute. Your tickets arrive by email.'), 'photo' => $pic(5)]),
            ]];
        }
        $pages[] = ['slug' => 'gallery', 'title' => __('Gallery'), 'nav' => true, 'sections' => [
            $banner(__('Gallery'), __('A look inside'), $pic(6)),
            $sec('gallery', ['kicker' => '', 'heading' => __('Moments from past events'), 'photos' => array_slice($all, 0, 12), 'layout' => 'grid']),
        ]];
        return $pages;
    }

    /** Velvet, Noir, Archway and Gallery: an About page and a Gallery page, photos from the template demo first. */
    public static function armPages(Restaurant $r): array
    {
        $lib = array_column(self::library($r), 'path');
        $all = array_values(array_unique(array_merge(array_values(array_intersect((array) request()->attributes->get('demo_pics', []), $lib)), $lib)));
        $pic = fn (int $i) => $all ? $all[$i % count($all)] : '';
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $banner = fn (string $h, string $t, string $photo) => $sec('hero', ['kicker' => '', 'heading' => $h, 'text' => $t, 'photo' => $photo, 'photos' => [], 'video' => '', 'buttons' => []]);
        $main = $r->takesTables() ? 'book' : 'contact';
        $about = [
            $banner(__('About us'), __('The people, the kitchen and the room'), $pic(1)),
            $sec('feature', ['kicker' => __('Our story'), 'heading' => __('How it all began'), 'text' => __("Tell guests how the restaurant started and what you set out to do.\n\nA few honest lines are better than many."), 'photo' => $pic(2), 'side' => 'right', 'label' => '', 'link' => '']),
            $sec('feature', ['kicker' => __('The kitchen'), 'heading' => __('Seasonal, simple and careful'), 'text' => __('Say how you cook: where the ingredients come from, what changes with the seasons, and the dishes guests ask for again.'), 'photo' => $pic(3), 'side' => 'left', 'label' => __('See the menu'), 'link' => 'menu']),
        ];
        if (($hl = self::hoursLines($r)) !== '') {
            $about[] = $sec('hours', ['heading' => __('Opening hours'), 'lines' => $hl, 'photo' => '']);
        }
        $about[] = $sec('quotes', ['heading' => '', 'photo' => '', 'style' => 'rotate', 'items' => [
            ['title' => __('Guest name (example)'), 'text' => __('Paste a few words a guest wrote about their visit.'), 'photo' => ''],
            ['title' => __('Guest name (example)'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => ''],
        ]]);
        $about[] = $sec('cta', ['kicker' => __('We’d love to see you'), 'heading' => __('Reserve your table'), 'text' => '', 'label' => self::label($r, $main), 'link' => $main, 'photo' => $pic(4), 'video' => '']);
        $gallery = [
            $banner(__('Gallery'), __('A look at the food and the room'), $pic(5)),
            $sec('gallery', ['kicker' => __('A look around'), 'heading' => __('Food, drink and the dining room'), 'photos' => array_slice($all, 0, 12), 'layout' => 'grid']),
            $sec('cta', ['kicker' => __('Come and see for yourself'), 'heading' => __('Book a table'), 'text' => '', 'label' => self::label($r, $main), 'link' => $main, 'photo' => $pic(6), 'video' => '']),
        ];
        return [
            ['slug' => 'about', 'title' => __('About us'), 'nav' => true, 'sections' => $about],
            ['slug' => 'gallery', 'title' => __('Gallery'), 'nav' => true, 'sections' => $gallery],
        ];
    }

    public static function journalPages(Restaurant $r): array
    {
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $j = self::journal($r);
        $pages = [['slug' => 'journal', 'title' => __('Journal'), 'nav' => false, 'sections' => [
            $sec('cards', ['kicker' => __('Journal'), 'heading' => __('Ideas, walks and tips for your stay'), 'text' => '', 'items' => array_map(fn ($a) => ['icon' => '', 'title' => $a['title'], 'text' => $a['teaser'], 'photo' => $a['photo'], 'link' => '/' . $a['slug']], $j)]),
            $sec('newsletter', ['kicker' => __('Stay in touch'), 'heading' => __('New articles and late deals by email'), 'text' => __('Now and then, never too often.')]),
        ]]];
        foreach ($j as $a) {
            $pages[] = ['slug' => $a['slug'], 'title' => $a['title'], 'nav' => false, 'sections' => [
                $sec('hero', ['kicker' => __('Journal'), 'heading' => $a['title'], 'text' => $a['teaser'], 'photo' => $a['photo'], 'photos' => [], 'video' => '', 'style' => 'photo', 'buttons' => []]),
                $sec('text', ['kicker' => '', 'heading' => '', 'text' => $a['body']]),
                $sec('cta', ['kicker' => '', 'heading' => __('Find a place to stay'), 'text' => '', 'label' => __('Check availability'), 'link' => 'stay', 'photo' => '', 'video' => '']),
            ]];
        }
        return $pages;
    }

    public static function layout(Restaurant $r, string $template): array
    {
        $pics = array_column(self::library($r), 'path');
        $pic = fn (int $i) => $pics ? $pics[$i % count($pics)] : '';
        $sec = fn (string $type, array $extra = []) => ['id' => self::id(), 'type' => $type, 'on' => true] + $extra;
        $book = $r->takesTables();
        // The Cottage template: holiday cottages, lodges and cabins. A tall photo with the booking bar over its foot,
        // a welcome with an icon for each kind of place, three of them, things to do, a photo banner, guests' words,
        // every place to book, and a strip of photos.
        if ($template === 'home' && self::has($r, 'stays') && ($one = self::single($r, ['template' => 'home']))) {
            return self::homeLayout($r, $one, $sec);
        }
        if ($template === 'cottage' && self::has($r, 'stays')) {
            return self::cottageLayout($r, $pics, $sec);
        }
        // Bakery & café: any business; its shop, café tables and gift vouchers when it has them.
        if ($template === 'bakery' && ! self::has($r, 'stays')) {
            return self::bakeryLayout($r, $pics, $sec);
        }
        // Takeaway: a business that takes orders online (collection or delivery).
        if ($template === 'takeaway' && self::has($r, 'ordering')) {
            return self::takeawayLayout($r, $pics, $sec);
        }
        // Wellness: a beauty or spa business (appointments, no rooms to stay in).
        if ($template === 'wellness' && ! self::has($r, 'stays') && self::has($r, 'leisure')) {
            return self::wellnessLayout($r, $pics, $sec);
        }
        // Maker's shop: a shop of handmade things, with classes (events) to book.
        if ($template === 'pottery') {
            return self::makerLayout($r, $pics, $sec);
        }
        // Conference & events: an events venue, conference centre or any business with events or function rooms.
        if ($template === 'summit') {
            return self::summitLayout($r, $pics, $sec);
        }
        // The Patio family: restaurants, cafés and bars (any business that isn't only a place to stay).
        if (! empty(self::TEMPLATES[$template]['patio']) && ! (self::has($r, 'stays') && ! $book)) {
            return self::patioLayout($r, $pics, $sec, $template);
        }
        // Fine dining and Dining room: restaurants that take tables.
        if (in_array($template, ['grand', 'classic'], true) && $book) {
            return self::grandLayout($r, $pics, $sec, $template);
        }
        // Brasserie: a restaurant that takes tables (a dark welcome, the story, opening times, why us, dishes, booking).
        if ($template === 'brasserie' && $book) {
            return self::brasserieLayout($r, $pics, $sec);
        }
        // Country house: a full-screen welcome, then a card for each part of the place (rooms, food, spa, events).
        if ($template === 'country' && self::has($r, 'stays')) {
            return self::countryLayout($r, $pics, $sec);
        }
        // A place to stay: Suite with rooms (a hotel), or any template for a business with stays and no tables
        // (holiday cottages, lodges, glamping). Rooms first, then the spa and leisure; food only when it serves food.
        if (self::has($r, 'stays') && ($template === 'suite' || ! $book)) {
            $food = $book;
            $spa = self::has($r, 'leisure');
            $kinds = self::stayTypes($r)->pluck('kind')->unique()->values()->all();
            $placeWord = count($kinds) === 1 ? (\App\Models\StayType::GROUPS[$kinds[0]] ?? 'Rooms & suites') : ($food ? 'Rooms & suites' : 'Places to stay');
            // Rooms' photos lead; the food photos go with the restaurant; the spa's own photo with the spa.
            // The rooms' own photos (each room type's pictures), so a dining shot filed with the rooms doesn't lead.
            $typePics = self::stayTypes($r)->get()->flatMap(fn ($t) => (array) $t->photos)->all();
            $rp = array_values(array_intersect($typePics, $pics)) ?: array_values(array_filter($pics, fn ($x) => str_starts_with($x, 'stays/')));
            $fp = array_values(array_filter($pics, fn ($x) => str_starts_with($x, 'menu/')));
        $fp = array_values(array_unique(array_merge(array_values(array_intersect((array) request()->attributes->get('demo_pics', []), $pics)), $fp)));
            $op = array_values(array_diff($pics, $rp, $fp));
            $rp = $rp ?: $pics; $fp = $fp ?: $pics;
            $room = fn (int $i) => $rp[$i % count($rp)] ?? '';
            $foodPic = fn (int $i) => $fp[$i % count($fp)] ?? '';
            $spaPic = (string) (((array) ($r->setting('leisure_photos') ?: []))['spa'] ?? '') ?: ($op[0] ?? $room(1));
            $pics = array_values(array_unique(array_merge($rp, $op, $food ? $fp : [])));
            $pic = fn (int $i) => $pics ? $pics[$i % count($pics)] : '';
            // The banner: the photos chosen for it, or the rooms'.
            $heroPics = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
            $hotel = [
                $sec('hero', ['kicker' => __('Welcome to'), 'heading' => $r->name, 'text' => $food && $spa ? __('Rooms, a spa and a restaurant, all under one roof.') : ($spa ? __('Places to stay, with a spa and plenty to do.') : ($food ? __('Rooms and a restaurant, with a warm welcome.') : __('Comfortable places to stay, in a beautiful spot.'))), 'photo' => $heroPics[0] ?? $room(0), 'photos' => $heroPics ?: array_slice($rp, 0, 3), 'buttons' => array_values(array_filter(['stay', $spa ? 'spa' : null, $food ? 'book' : null, ! $food ? 'contact' : null]))]),
                $sec('stay', ['kicker' => '', 'heading' => __('Stay with us'), 'text' => '', 'style' => 'inline']),
                $sec('text', ['kicker' => __('A warm welcome'), 'heading' => $food ? __('About the hotel') : __('About us'), 'text' => $food ? __('Tell guests what makes a stay here special: the setting, the rooms, the people and the little touches.') : __('Tell guests what makes a stay here special: the setting, the views, what’s nearby and the little touches.')]),
                $sec('rooms', ['kicker' => __('Stay'), 'heading' => __($placeWord), 'text' => __('Each one is different. Choose your dates to see what’s free and the price for your stay.'), 'count' => 3]),
            ];
            // Bold: the ways to browse as Popular collections.
            if ($template === 'bold' && count($ct = self::collectionTiles(self::stayTypes($r)->get())) >= 3) {
                $hotel[] = $sec('collections', ['heading' => __('Popular collections'), 'text' => __('Bring the dog, gather the whole family or slip away for two: our places to stay, gathered by the kind of break you have in mind.'), 'items' => array_slice($ct, 0, 12)]);
            }
            if (self::has($r, 'packages')) {
                $hotel[] = $sec('packages', ['kicker' => __('Breaks'), 'heading' => __('Packages'), 'text' => __('Everything in one price. Choose a package, then your dates.'), 'count' => 3]);
            }
            if (self::has($r, 'leisure')) {
                $hotel[] = $sec('feature', ['kicker' => __('Relax'), 'heading' => __('The spa'), 'text' => __('Treatments, a pool and time to unwind. Book a treatment, or a day in the spa, for yourself or as a gift.'), 'photo' => $spaPic, 'side' => 'right', 'label' => __('Spa and leisure'), 'link' => 'spa']);
                $hotel[] = $sec('spa', ['kicker' => __('Facilities'), 'heading' => __('Spa, leisure and activities'), 'text' => '', 'count' => 8]);
            }
            if ($food) {
                $hotel[] = $sec('feature', ['kicker' => __('Eat and drink'), 'heading' => __('The restaurant'), 'text' => __('Breakfast, lunch and dinner, with seasonal food from local growers. Open to hotel guests and visitors.'), 'photo' => $foodPic(0), 'side' => 'left', 'label' => __('See the menu'), 'link' => 'menu']);
                $hotel[] = $sec('menu', ['kicker' => __('From the kitchen'), 'heading' => __('On the menu'), 'text' => '', 'count' => 6]);
                $hotel[] = $sec('booking', ['kicker' => '', 'heading' => __('Reservations'), 'text' => '', 'photo' => '', 'style' => 'bar']);
            } else {
                $hotel[] = $sec('features', ['kicker' => __('Around and about'), 'heading' => __('Things to do nearby'), 'items' => [
                    ['title' => __('Walks'), 'text' => __('The best routes from the door, short and long.'), 'photo' => '', 'link' => ''],
                    ['title' => __('Places to visit'), 'text' => __('Villages, gardens and sights within an easy drive.'), 'photo' => '', 'link' => ''],
                    ['title' => __('Getting here'), 'text' => __('Nearest station, parking and directions.'), 'photo' => '', 'link' => ''],
                    ['title' => __('Good to know'), 'text' => __('Check-in times, dogs, and what’s provided.'), 'photo' => '', 'link' => ''],
                ]]);
            }
            $hotel[] = $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($pics, 0, 8), 'layout' => 'strip']);
            $hotel[] = $sec('quotes', ['heading' => '', 'photo' => self::scenery($r)[2] ?? $pic(2), 'style' => 'cards', 'items' => [
                ['title' => __('Guest name'), 'text' => __('Paste a few words a guest wrote about their stay.'), 'photo' => '', 'link' => ''],
                ['title' => __('Guest name'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => '', 'link' => ''],
            ]]);
            if ($r->allows('vouchers')) {
                $hotel[] = $sec('vouchers', ['kicker' => __('The perfect present'), 'heading' => __('Gift vouchers'), 'text' => $food ? __('A stay, a spa day or dinner, sent by email.') : __('A stay, sent by email.'), 'style' => 'row']);
            }
            $hotel[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
            return $hotel;
        }
        // A salon (all appointments, no tables or rooms): services first, the team, products from the shop.
        if (self::salonOnly($r)) {
            $shop = self::has($r, 'shop');
            // The welcome photos (banners) slide at the top; the other photos are for the rest of the page.
            $heroPics = array_values(array_filter((array) $r->setting('hero_photos'), fn ($p) => in_array($p, $pics, true)));
            // A photo chosen for one section (the team, colour), when it's one of the venue's own.
            $own = fn (string $key) => in_array((string) $r->setting($key), $pics, true) ? (string) $r->setting($key) : null;
            if ($heroPics) {
                $rest = array_values(array_diff($pics, $heroPics)) ?: $pics;
                $pic = fn (int $i) => $rest[$i % count($rest)];
            }
            $salon = [
                $sec('hero', ['kicker' => __('Hair studio'), 'heading' => $r->name, 'text' => __('Cuts, colour and styling in a calm, light studio. Book online in a minute.'), 'photo' => $heroPics[0] ?? $pic(0), 'photos' => $heroPics ?: array_slice($pics, 0, 3), 'buttons' => array_values(array_filter(['spa', $shop ? 'shop' : 'contact']))]),
                $sec('text', ['kicker' => __('Welcome'), 'heading' => __('About the studio'), 'text' => __('Tell clients what you love doing, who you are and what a visit feels like.')]),
                $sec('spa', ['kicker' => __('Our menu'), 'heading' => __('Services and prices'), 'text' => __('Choose a service to see the free times. Book one, or several together.'), 'count' => 12]),
                $sec('feature', ['kicker' => __('Colour'), 'heading' => __('Colour that suits you'), 'text' => __('Tints, balayage and glossing, mixed for you after a chat about what you want.'), 'photo' => $own('salon_colour_photo') ?? $pic(1), 'side' => 'right', 'label' => self::label($r, 'spa'), 'link' => 'spa']),
            ];
            if ($shop) {
                $salon[] = $sec('products', ['kicker' => __('Take it home'), 'heading' => __('Our favourite products'), 'text' => __('The same care and styling products we use in the studio.'), 'count' => 8]);
            }
            $salon[] = $sec('feature', ['kicker' => __('The team'), 'heading' => __('Meet your stylists'), 'text' => __('A few words about the people behind the chair, and what each loves to do.'), 'photo' => $own('salon_team_photo') ?? $pic(2), 'side' => 'left', 'label' => '', 'link' => '']);
            $salon[] = $sec('quotes', ['heading' => '', 'photo' => $pic(3), 'style' => 'cards', 'items' => [
                ['title' => __('Client name'), 'text' => __('Paste a few words a client wrote about their visit.'), 'photo' => '', 'link' => ''],
                ['title' => __('Client name'), 'text' => __('Another client’s words, with their permission.'), 'photo' => '', 'link' => ''],
            ]]);
            $salon[] = $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($rest ?? $pics, 0, 8), 'layout' => 'strip']);
            if ($r->allows('vouchers')) {
                $salon[] = $sec('cta', ['kicker' => __('A lovely present'), 'heading' => __('Gift vouchers'), 'text' => __('For any service or product, sent by email.'), 'label' => __('Buy a gift voucher'), 'link' => 'vouchers', 'photo' => '']);
            }
            $salon[] = $sec('hours', ['heading' => __('Opening times'), 'lines' => self::hoursLines($r), 'photo' => $pic(4)]);
            $salon[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
            return $salon;
        }
        $out = [
            $sec('hero', ['kicker' => __('Welcome to'), 'heading' => $r->name, 'text' => __('Seasonal food, made here every day.'), 'photo' => $pic(0), 'photos' => array_slice($pics, 0, 3), 'buttons' => array_values(array_filter([$book ? 'book' : null, 'menu']))]),
            $sec('text', ['kicker' => __('Made with care'), 'heading' => __('Our story'), 'text' => __('Tell guests how it started, who cooks and what you love to serve.')]),
            $sec('pair', ['photos' => array_slice($pics, 0, 2)]),
            $sec('sign', ['kicker' => __('Head chef'), 'heading' => __('Your name'), 'photo' => '']),
            $sec('feature', ['kicker' => __('From our kitchen'), 'heading' => __('Ingredients'), 'text' => __('Where your produce comes from: the farms, growers and suppliers you trust.'), 'photo' => $pic(1), 'side' => 'right', 'label' => __('See the menu'), 'link' => 'menu']),
            $sec('menu', ['kicker' => __('Something for everyone'), 'heading' => __('Our menu'), 'text' => '', 'count' => 8]),
            $sec('features', ['kicker' => '', 'heading' => '', 'items' => [
                ['title' => __('Fresh ingredients'), 'text' => __('Bought in season and cooked the same day.'), 'photo' => '', 'link' => ''],
                ['title' => __('Made here'), 'text' => __('Breads, sauces and puddings from our own kitchen.'), 'photo' => '', 'link' => ''],
                ['title' => __('Local suppliers'), 'text' => __('Name the farms and producers you work with.'), 'photo' => '', 'link' => ''],
                ['title' => __('Every diet'), 'text' => __('Vegan, vegetarian and gluten-free choices every day.'), 'photo' => '', 'link' => ''],
            ]]),
        ];
        if ($book) {
            // A slim bar (guests and date) that opens the site's own Book a table page.
            $out[] = $sec('booking', ['kicker' => __('Join us'), 'heading' => __('Reservations'), 'text' => __('Choose a day and time, and we’ll see you soon.'), 'photo' => '', 'style' => 'bar']);
        }
        $out[] = $sec('tabs', ['heading' => __('This week’s specials'), 'items' => [
            ['title' => __('Small plates'), 'text' => __('Describe a special or a dish you are proud of.'), 'photo' => $pic(3), 'link' => ''],
            ['title' => __('Sunday lunch'), 'text' => __('When it is served and what comes with it.'), 'photo' => $pic(4), 'link' => ''],
            ['title' => __('Puddings'), 'text' => __('The sweet things guests ask for again.'), 'photo' => $pic(5), 'link' => ''],
        ]]);
        $out[] = $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($pics, 0, 8), 'layout' => 'strip']);
        $out[] = $sec('feature', ['kicker' => __('Meet the team'), 'heading' => __('Our chef'), 'text' => __('A few words about the person behind the food.'), 'photo' => $pic(6), 'side' => 'right', 'label' => $book ? __('Book a table') : '', 'link' => $book ? 'book' : '']);
        $out[] = $sec('hours', ['heading' => __('Opening times'), 'lines' => self::hoursLines($r), 'photo' => $pic(7)]);
        $out[] = $sec('contact', ['heading' => __('Find us'), 'text' => '', 'map' => true, 'photo' => '']);
        // Each template leans on the pieces it was made for.
        if ($template === 'atelier') {
            array_splice($out, 2, 0, [$sec('timetable', ['heading' => __('When we serve'), 'text' => __('Lunch, dinner and drinks: the times for each.'), 'items' => [
                ['title' => __('Lunch'), 'text' => __('Tuesday to Saturday, 12 to 2:30'), 'photo' => '', 'link' => ''],
                ['title' => __('Dinner'), 'text' => __('Tuesday to Saturday, 6 to 9:30'), 'photo' => '', 'link' => ''],
                ['title' => __('Sunday'), 'text' => __('12 to 4, roasts and puddings'), 'photo' => '', 'link' => ''],
                ['title' => __('Bar'), 'text' => __('Open all day from 11'), 'photo' => '', 'link' => ''],
            ]])]);
            foreach ($out as &$o) {
                if ($o['type'] === 'menu') { $o['photos'] = array_slice($pics, 1, 2); }
            }
            unset($o);
        }
        if ($template === 'suite') {
            $out[] = $sec('quotes', ['heading' => '', 'photo' => $pic(2), 'style' => 'cards', 'items' => [
                ['title' => __('Guest name'), 'text' => __('Paste a few words a guest wrote about their visit.'), 'photo' => '', 'link' => ''],
                ['title' => __('Guest name'), 'text' => __('Another guest’s words, with their permission.'), 'photo' => '', 'link' => ''],
            ]]);
        }
        return $out;
    }

    /** "Monday to Friday: 12:00 to 21:30" lines from the booking times; staff can change them. */
    public static function hoursLines(Restaurant $r): string
    {
        $days = [1 => __('Monday'), 2 => __('Tuesday'), 3 => __('Wednesday'), 4 => __('Thursday'), 5 => __('Friday'), 6 => __('Saturday'), 7 => __('Sunday')];
        $by = [];
        foreach ($r->periods as $p) {
            $by[$p->weekday][] = substr((string) $p->first_booking, 0, 5) . '–' . substr((string) $p->last_booking, 0, 5);
        }
        if (! $by) {
            return '';
        }
        $out = [];
        foreach ($days as $n => $d) {
            $out[] = $d . ': ' . (isset($by[$n]) ? implode(', ', $by[$n]) : __('Closed'));
        }
        return implode("\n", $out);
    }

    /** Opening times in short rows, days with the same hours joined: [['Mon – Fri', '12:00–22:00'], ...]. */
    public static function hoursRows(Restaurant $r): array
    {
        $short = [1 => __('Mon'), 2 => __('Tue'), 3 => __('Wed'), 4 => __('Thu'), 5 => __('Fri'), 6 => __('Sat'), 7 => __('Sun')];
        $by = [];
        foreach ($r->periods as $p) {
            $by[$p->weekday][] = substr((string) $p->first_booking, 0, 5) . '–' . substr((string) $p->last_booking, 0, 5);
        }
        if (! $by) {
            return [];
        }
        $rows = [];
        foreach ($short as $n => $d) {
            $v = isset($by[$n]) ? implode(', ', array_unique($by[$n])) : __('Closed');
            $last = count($rows) - 1;
            if ($last >= 0 && $rows[$last][2] === $v) { $rows[$last][1] = $d; } else { $rows[] = [$d, $d, $v]; }
        }
        return array_map(fn ($x) => [$x[0] === $x[1] ? $x[0] : $x[0] . ' – ' . $x[1], $x[2]], $rows);
    }

    public static function id(): string
    {
        return 's' . substr(bin2hex(random_bytes(5)), 0, 8);
    }

    public static function draft(Restaurant $r): array
    {
        $d = $r->setting('site_draft');
        return is_array($d) && ! empty($d['pages']) ? self::normalise($r, $d) : self::starter($r);
    }

    public static function live(Restaurant $r): ?array
    {
        if (! $r->setting('site_on') || ! $r->allows('website')) {
            return null;
        }
        $l = $r->setting('site_live');
        return is_array($l) && ! empty($l['pages']) ? $l : null;
    }

    /** A page by its path ('' for home), or null. */
    public static function page(array $site, string $slug): ?array
    {
        foreach ($site['pages'] as $p) {
            if ($p['slug'] === $slug && empty($p['link'])) {
                return $p;
            }
        }
        return null;
    }

    /** Paths of the live site's own pages and its booking pages, for the venue's address to answer. */
    public static function slugs(Restaurant $r): array
    {
        $l = self::live($r);
        if (! $l) {
            return [];
        }
        $own = array_filter(array_map(fn ($p) => empty($p['link']) ? $p['slug'] : '', $l['pages']));
        $booking = array_keys(array_filter(self::BOOKING_PAGES, fn ($k) => $k !== 'checkout' && self::offers($r, $k)));
        return array_values(array_unique(array_merge($own, $booking)));
    }

    /** Does the venue offer this booking page: tables, rooms, a menu with dishes on it, ordering, vouchers, events? */
    public static function offers(Restaurant $r, string $key): bool
    {
        static $menus = [];
        if ($key === 'menu') {
            return $menus[$r->id] ??= $r->menus()->where('visible', true)->exists();
        }
        if ($key === 'contact') {
            return true;
        }
        // The one checkout: wherever there's something to book or buy.
        if ($key === 'checkout') {
            return $r->takesTables() || self::has($r, 'stays') || $r->allows('leisure') || $r->sellsVouchers() || self::has($r, 'ordering') || self::has($r, 'shop');
        }
        return self::target($r, $key) !== null;
    }

    /** What the places to stay are called: "Cottages" when every one is a cottage, "Our rooms" for a hotel, else "Places to stay". */
    public static function placesWord(Restaurant $r): string
    {
        $kinds = self::stayTypes($r)->pluck('kind')->unique()->values()->all();
        if (count($kinds) === 1 && $kinds[0] !== 'room') {
            return __(\App\Models\StayType::GROUPS[$kinds[0]] ?? 'Places to stay');
        }
        return $r->takesTables() || $kinds === ['room'] ? __('Our rooms') : __('Places to stay');
    }

    /** The site path of a booking page ('our-menu' for the menu), or null. */
    public static function bookingSlug(string $key): ?string
    {
        return array_search($key, self::BOOKING_PAGES, true) ?: null;
    }

    /**
     * A booking page of a template site: the template's header and footer around the booking form, menu,
     * order page, vouchers or events, in the looks made for websites. Null when the venue doesn't offer it.
     */
    public static function bookingPage(Restaurant $r, array $site, string $slug): ?array
    {
        $key = self::BOOKING_PAGES[$slug] ?? null;
        if (! $key || ! self::offers($r, $key)) {
            return null;
        }
        // The next step, on the site's own page too: the guest's details for a table, or the order checkout.
        $step = null;
        // The one checkout: everything in the basket, the guest's details once, one payment. The old checkout steps
        // of rooms, treatments and orders show it too, and choosing a table time puts the table in the basket.
        $basket = ['type' => 'basketcheckout', 'kicker' => '', 'heading' => __('Checkout'), 'text' => ''];
        if ($key === 'checkout') {
            $step = $basket;
        } elseif ($key === 'book' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('date')) && preg_match('/^\d{2}:\d{2}$/', (string) request('time')) && (int) request('party') >= 1 && request()->isMethod('get')) {
            app(\App\Http\Controllers\Public\CheckoutController::class)->setTable($r, (string) request('date'), (string) request('time'), (int) request('party'));
            $step = $basket;
        } elseif (in_array($key, ['stay', 'spa', 'order'], true) && (($key === 'stay' && request('basket')) || ($key !== 'stay' && request('checkout'))) && request()->isMethod('get')) {
            $step = $basket;
        }
        if ($step) {
        } elseif ($key === 'book' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('date')) && preg_match('/^\d{2}:\d{2}$/', (string) request('time')) && (int) request('party') >= 1) {
            $step = ['type' => 'bookdetails', 'kicker' => '', 'heading' => __('Your details'), 'text' => ''];
        } elseif ($key === 'vouchers' && preg_match('/^(e\d+|\d+|custom)$/', (string) request('choice'))) {
            $step = ['type' => 'vouchercheckout', 'kicker' => '', 'heading' => __('Your gift voucher'), 'text' => ''];
        } elseif ($key === 'stay' && (int) request('view')) {
            $step = ['type' => 'roomview', 'kicker' => '', 'heading' => '', 'text' => ''];
        } elseif ($key === 'stay' && request('basket')) {
            $step = ['type' => 'roomcheckout', 'kicker' => '', 'heading' => __('Check out'), 'text' => ''];
        } elseif ($key === 'stay' && (int) request('type') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('arrival'))) {
            $step = ['type' => 'roombook', 'kicker' => '', 'heading' => $r->selfCatering() ? __('Make a booking') : __('Book your :v1', ['v1' => self::kindWord(self::stayTypes($r)->find((int) request('type'))?->kind ?? 'room')]), 'text' => ''];
        } elseif ($key === 'shop' && (int) request('item')) {
            // A product's own page: photos, description, add to basket and more from its collection.
            $step = ['type' => 'productview', 'kicker' => '', 'heading' => '', 'text' => ''];
        } elseif ($key === 'packages' && (int) request('pkg')) {
            $step = ['type' => 'packageview', 'kicker' => '', 'heading' => '', 'text' => ''];
        } elseif ($key === 'spa' && request('checkout')) {
            $step = ['type' => 'spacheckout', 'kicker' => '', 'heading' => __('Your booking'), 'text' => ''];
        } elseif ($key === 'spa' && (int) request('service')) {
            $step = ['type' => 'spabook', 'kicker' => '', 'heading' => __('Book a treatment'), 'text' => ''];
        } elseif ($key === 'account') {
            // The customer's account, in the website's own look: sign in or join, then their bookings, orders, addresses and details.
            $step = ['type' => 'account', 'kicker' => '', 'heading' => __('Your account'), 'text' => ''];
        } elseif ($key === 'order' && request('checkout')) {
            $step = ['type' => 'checkout', 'kicker' => '', 'heading' => __('Your order'), 'text' => ''];
        }
        if ($step) {
            $pvName = $step['type'] === 'productview' ? \App\Models\MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->whereKey((int) request('item'))->value('name') : null;
            $stepSecs = [['id' => 's' . substr(md5($slug), 0, 8), 'on' => true] + $step];
            // Pâtisserie: the account opens with a photo banner too, like every other page.
            if ((in_array($site['template'] ?? '', ['patisserie', 'pottery'], true) || (($site['template'] ?? '') !== 'country' && self::scenery($r))) && $key === 'account' && ($bp = self::pageBannerPic($r, $site['template'] ?? '', 'account'))) {
                $stepSecs[0]['heading'] = '';
                array_unshift($stepSecs, ['id' => 's' . substr(md5($slug . 'b'), 0, 8), 'on' => true, 'type' => 'hero', 'kicker' => '', 'heading' => __('Your account'), 'text' => __('Your bookings, orders, addresses and details'), 'photo' => $bp, 'photos' => [], 'video' => '', 'buttons' => []]);
            }
            return ['slug' => $slug, 'title' => $pvName ?: self::label($r, $key), 'nav' => false, 'booking' => $key, 'step' => true, 'sections' => $stepSecs];
        }
        $s = match ($key) {
            'contact' => [
                ['type' => 'contact', 'heading' => __('Find us'), 'text' => '', 'map' => true],
                ['type' => 'form', 'kicker' => __('Get in touch'), 'heading' => __('Send us a message'), 'text' => __('We’ll reply by email as soon as we can.')],
                ['type' => 'hours', 'heading' => __('Opening times'), 'lines' => self::hoursLines($r)],
            ],
            'book' => ['type' => 'booking', 'kicker' => '', 'heading' => __('Book a table'), 'text' => __('Choose a day and time, and we’ll see you soon.'), 'style' => 'inline'],
            'stay' => ['type' => 'rooms', 'kicker' => '', 'heading' => self::placesWord($r), 'text' => __('Choose your dates to see the :v1 that are free, and the price for your stay.', ['v1' => self::unitWord($r, true)])],
            'spa' => self::salonOnly($r) ? ['type' => 'spa', 'kicker' => '', 'heading' => __('Book an appointment'), 'text' => __('Choose a service to see the free times. Book one, or several together.')]
                : ['type' => 'spa', 'kicker' => '', 'heading' => __('Spa and leisure'), 'text' => __('Treatments, sessions and facilities. Choose one to see the free times and book.')],
            'menu' => ['type' => 'fullmenu', 'kicker' => '', 'heading' => __('Our menu'), 'text' => __('Vegan, vegetarian and gluten-free marked, with every allergen.')],
            'order' => ['type' => 'order', 'kicker' => '', 'heading' => __('Order online'), 'text' => __('Choose your food, then a time to collect it.'), 'style' => 'inline'],
            'vouchers' => ['type' => 'vouchers', 'kicker' => __('The perfect present'), 'heading' => __('Gift vouchers'), 'text' => __('Sent by email, or printed at home.'), 'style' => 'embed'],
            'events' => ['type' => 'events', 'heading' => __('What’s on'), 'text' => ''],
            'shop' => ['type' => 'shopgrid', 'kicker' => '', 'heading' => __('Shop'), 'text' => ''],
            'packages' => ['type' => 'packages', 'kicker' => '', 'heading' => __('Packages'), 'text' => __('Breaks with everything in one price. Choose a package, then your dates.')],
            'groups' => ['type' => 'groups', 'kicker' => '', 'heading' => __('Groups and parties'), 'text' => __('Birthdays, get-togethers, private dining and more. Tell us what you have in mind and we’ll come back to you with ideas and prices.')],
        };
        $list = isset($s['type']) ? [$s] : $s;
        // Country house: every page opens with a short photo banner and its name.
        if (($site['template'] ?? '') === 'country' && $key !== 'account') {
            $cp = self::countryPics($r, array_column(self::library($r), 'path'));
            $bp = match ($key) { 'stay', 'packages' => $cp['room'](1), 'menu', 'book' => $cp['food'](1), 'spa' => $cp['spa'], default => $cp['other'](2) };
            $first = $list[0] ?? [];
            $list = array_merge([['type' => 'hero', 'kicker' => '', 'heading' => self::label($r, $key), 'text' => (string) ($first['text'] ?? ''), 'photo' => $bp, 'photos' => [], 'video' => '', 'buttons' => []]],
                array_map(fn ($x) => array_merge($x, ['text' => ($x === $first) ? '' : ($x['text'] ?? '')]), $list));
        }
        // Pâtisserie: every page opens with a photo banner and its name, a different photo on each (as About us does);
        // the page's own heading goes, as the banner carries it.
        if ((in_array($site['template'] ?? '', ['patisserie', 'pottery'], true) || (($site['template'] ?? '') !== 'country' && self::scenery($r))) && $key !== 'account') {
            $bp = self::pageBannerPic($r, $site['template'] ?? '', $key);
            if ($bp) {
                $first = $list[0] ?? [];
                $list = array_merge([['type' => 'hero', 'kicker' => '', 'heading' => self::label($r, $key), 'text' => (string) ($first['text'] ?? ''), 'photo' => $bp, 'photos' => [], 'video' => '', 'buttons' => []]],
                    array_map(fn ($x) => $x === $first ? array_merge($x, ['heading' => '', 'kicker' => '', 'text' => '']) : $x, $list));
            }
        }
        $n = self::normalise($r, ['template' => $site['template'] ?? 'fresh', 'pages' => [['sections' => array_map(fn ($x) => $x + ['on' => true], $list)]]]);
        $sections = $n['pages'][0]['sections'];
        return $sections ? ['slug' => $slug, 'title' => self::label($r, $key), 'nav' => false, 'booking' => $key, 'sections' => $sections] : null;
    }

    /** Cleans a draft from the editor: known fields only, plain text, safe links, photos of this venue. */
    public static function normalise(Restaurant $r, array $in): array
    {
        $str = fn ($v, int $max) => mb_substr(trim(strip_tags((string) $v)), 0, $max);
        $hex = fn ($v) => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $v) ? strtolower($v) : '';
        $photo = fn ($v) => self::ownPhoto($r, (string) $v) ? (string) $v : '';
        $types = self::sectionTypes($r);
        $out = [
            'template' => isset(self::TEMPLATES[$in['template'] ?? '']) ? $in['template'] : 'fresh',
            'accent' => $hex($in['accent'] ?? ''),
            'head' => in_array($in['head'] ?? '', self::FONTS, true) ? $in['head'] : '',
            'body' => in_array($in['body'] ?? '', self::FONTS, true) ? $in['body'] : '',
            'hero' => isset(self::HEROES[$in['hero'] ?? '']) ? $in['hero'] : '',
            'social' => [],
            'footer' => $str($in['footer'] ?? '', 400),
            'topline' => $str($in['topline'] ?? '', 120),
            'seo_title' => $str($in['seo_title'] ?? '', 70),
            'seo_description' => $str($in['seo_description'] ?? '', 170),
            'booking_open' => ($in['booking_open'] ?? '') === 'panel' ? 'panel' : '',
            'stay_focus' => (int) ($in['stay_focus'] ?? 0),
            'pages' => [],
        ];
        foreach (['instagram', 'facebook', 'tiktok'] as $s) {
            $u = trim((string) ($in['social'][$s] ?? ''));
            $out['social'][$s] = preg_match('#^https://([a-z0-9-]+\.)*(' . ($s === 'facebook' ? 'facebook\.com|fb\.com' : $s . '\.com') . ')(/|$)#i', $u) ? mb_substr($u, 0, 200) : '';
        }
        $seen = [];
        foreach (array_slice((array) ($in['pages'] ?? []), 0, 20) as $i => $p) {
            $slug = $i === 0 ? '' : self::slug((string) ($p['slug'] ?? $p['title'] ?? ''));
            if ($i > 0 && ($slug === '' || in_array($slug, $seen, true) || ! self::slugFree($slug))) {
                $slug = self::slug(($p['title'] ?? 'page') . '-' . ($i + 1));
            }
            $seen[] = $slug;
            $page = ['slug' => $slug, 'title' => $str($p['title'] ?? '', 40) ?: ($i === 0 ? __('Home') : __('Page')), 'nav' => (bool) ($p['nav'] ?? true), 'sections' => []];
            $link = (string) ($p['link'] ?? '');
            if ($i > 0 && isset(self::BUTTONS[$link])) {
                $page['link'] = $link; // a menu entry that opens a BookSuite page: the menu, booking, vouchers…
            }
            foreach (array_slice((array) ($p['sections'] ?? []), 0, 30) as $s) {
                $type = (string) ($s['type'] ?? '');
                if (! isset($types[$type])) {
                    continue;
                }
                $sec = ['id' => preg_match('/^s[a-z0-9]{4,12}$/', (string) ($s['id'] ?? '')) ? $s['id'] : self::id(), 'type' => $type, 'on' => (bool) ($s['on'] ?? true)];
                foreach ($types[$type]['fields'] as $f) {
                    $sec[$f] = match ($f) {
                        'heading' => $str($s['heading'] ?? '', 120),
                        'kicker' => $str($s['kicker'] ?? '', 60),
                        'text' => $str($s['text'] ?? '', 3000),
                        'lines' => $str($s['lines'] ?? '', 1000),
                        'label' => $str($s['label'] ?? '', 40),
                        'link' => self::cleanLink((string) ($s['link'] ?? '')),
                        'photo' => $photo($s['photo'] ?? ''),
                        'video' => self::ownVideo($r, (string) ($s['video'] ?? '')) ? (string) $s['video'] : '',
                        'photos' => array_values(array_filter(array_map($photo, array_slice((array) ($s['photos'] ?? []), 0, 24)))),
                        'buttons' => array_values(array_intersect(array_keys(self::BUTTONS), (array) ($s['buttons'] ?? []))),
                        'count' => max(3, min(12, (int) ($s['count'] ?? 6))),
                        'side' => in_array($s['side'] ?? '', ['left', 'bg'], true) ? $s['side'] : 'right',
                        'map' => (bool) ($s['map'] ?? true),
                        'layout' => ($s['layout'] ?? '') === 'strip' ? 'strip' : 'grid',
                        'style' => isset(self::STYLES[$type][$s['style'] ?? '']) ? $s['style'] : array_key_first(self::STYLES[$type] ?? ['' => '']),
                        'items' => array_values(array_map(fn ($it) => [
                            'icon' => isset(self::ICONS[$it['icon'] ?? '']) ? $it['icon'] : '',
                            'filter' => self::cleanFilter((string) ($it['filter'] ?? '')),
                            'title' => $str($it['title'] ?? '', 80),
                            'text' => $str($it['text'] ?? '', 600),
                            'photo' => $photo($it['photo'] ?? ''),
                            'link' => self::cleanLink((string) ($it['link'] ?? '')),
                        ], array_filter(array_slice((array) ($s['items'] ?? []), 0, 12), 'is_array'))),
                    };
                }
                $page['sections'][] = $sec;
            }
            $out['pages'][] = $page;
        }
        if (! $out['pages']) {
            $out['pages'][] = ['slug' => '', 'title' => __('Home'), 'nav' => true, 'sections' => []];
        }
        return $out;
    }

    public static function slug(string $v): string
    {
        return trim(substr(preg_replace('/[^a-z0-9]+/', '-', strtolower(\Illuminate\Support\Str::ascii($v))), 0, 40), '-');
    }

    /** Not BookSuite's own path on the venue's address (menu, order, stay, booking pages…). */
    public static function slugFree(string $slug): bool
    {
        if (in_array($slug, self::RESERVED, true)) {
            return false;
        }
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (preg_match('#^r/\{restaurant\}/([a-z][a-z0-9-]*)#', $uri, $m) && $m[1] === $slug) {
                return false;
            }
        }
        return true;
    }

    /** A button's link: a page of this site ("/contact"), a BookSuite page ("book"), a web address, a phone or an email. */
    public static function cleanLink(string $v): string
    {
        $v = trim($v);
        if (isset(self::BUTTONS[$v]) || preg_match('#^/[a-z0-9-]{0,40}$#', $v) || preg_match('#^(tel:\+?[0-9 ]{5,20}|mailto:[^\s<>"]{3,120})$#', $v)) {
            return $v;
        }
        return preg_match('#^https?://[^\s<>"]{3,300}$#i', $v) ? $v : '';
    }

    /** Photos the venue can use: ones it uploaded here or to its brand and menus. */
    public static function ownPhoto(Restaurant $r, string $path): bool
    {
        if ($path === '' || str_contains($path, '..') || ! preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
            return false;
        }
        foreach (['site/', 'brand/', 'menu/', 'stays/', 'leisure/'] as $dir) {
            if (str_starts_with($path, $dir . $r->id . '/')) {
                return true;
            }
        }
        return false;
    }

    /** Every photo the venue can pick: its website uploads, then its brand and menu photos. */
    /** Ways to browse places to stay (Dogs welcome, Hot tub stays…), each with a photo and the filter it opens; only those with places. */
    public static function collectionTiles($types, array &$usedPics = []): array
    {
        // Photo tiles: ways to browse, each opening the places page filtered (only those with places to show).
        $tileList = [['dogs', 'Dogs welcome'], ['f:hottub', 'Hot tub stays'], ['f:families', 'Family friendly'], ['f:romantic', 'Romantic breaks'], ['f:groups', 'Big groups'], ['f:luxury', 'Luxury stays'],
            ['k:pod', 'Pods and shepherd’s huts'], ['f:water', 'By the water'], ['f:view', 'Great views'], ['f:countryside', 'Rural retreats'], ['f:value', 'Good value'], ['k:lodge', 'Lodges and cabins']];
        $tiles = [];
        foreach ($tileList as [$fk, $label]) {
            $q = self::filterQuery($fk);
            $match = $types->filter(fn ($t) => isset($q['dogs']) ? $t->pets : (isset($q['k']) ? in_array($t->kind, $q['k'], true) : ! array_diff($q['f'], (array) $t->amenities)));
            if (! $match->count()) { continue; }
            $ph = $match->flatMap(fn ($t) => (array) $t->photos)->first(fn ($p) => ! in_array($p, $usedPics, true)) ?: ($match->flatMap(fn ($t) => (array) $t->photos)->first() ?? '');
            $usedPics[] = $ph;
            $tiles[] = ['icon' => '', 'title' => __($label), 'text' => '', 'photo' => $ph, 'link' => '', 'filter' => $fk];
        }
        return $tiles;
    }

    /** Landscape photos of the area chosen for banners and big photo sections (setting scenery_photos), still on disk. */
    public static function scenery(Restaurant $r): array
    {
        $disk = Storage::disk('public');
        return array_values(array_filter((array) ($r->setting('scenery_photos') ?: []), fn ($p) => self::ownPhoto($r, (string) $p) && $disk->exists((string) $p)));
    }

    public static function library(Restaurant $r): array
    {
        $disk = Storage::disk('public');
        $s = $r->settings ?? [];
        $all = array_merge(
            (array) ($s['site_photos'] ?? []),
            array_filter([(string) ($s['photo'] ?? '')]),
            (array) ($s['hero_photos'] ?? []),
            (array) ($s['menu_hero_photos'] ?? []),
            // Photos already uploaded elsewhere in BookSuite: dishes, events and rooms.
            \App\Models\MenuItem::where('restaurant_id', $r->id)->whereNotNull('photo')->orderByDesc('id')->limit(40)->pluck('photo')->all(),
            $r->events()->whereNotNull('photo')->limit(12)->pluck('photo')->all(),
            self::stayPhotos($r),
        );
        // Only photos still on disk: settings can name a photo that was since removed.
        $all = array_values(array_unique(array_filter($all, fn ($p) => self::ownPhoto($r, (string) $p) && $disk->exists((string) $p))));
        return array_map(fn ($p) => ['path' => $p, 'url' => $disk->url($p)], $all);
    }

    /** The business's website films: [['video' => path, 'poster' => path], …], newest first. */
    public static function videos(Restaurant $r): array
    {
        $disk = Storage::disk('public');
        return array_values(array_filter((array) ($r->setting('site_videos') ?: []), fn ($v) => is_array($v) && ! empty($v['video']) && str_starts_with((string) $v['video'], 'site/' . $r->id . '/') && $disk->exists((string) $v['video'])));
    }

    /** One of the business's own website films. */
    public static function ownVideo(Restaurant $r, string $path): bool
    {
        return $path !== '' && in_array($path, array_column(self::videos($r), 'video'), true);
    }

    /** A section's film for the page: its own, or (for the demos) one set for that kind of section; with a still to show first. */
    public static function sectionVideo(Restaurant $r, array $s, bool $bookingPage): ?array
    {
        $disk = Storage::disk('public');
        $v = null;
        if (($s['video'] ?? '') !== '') {
            $v = collect(self::videos($r))->firstWhere('video', $s['video']);
        } elseif (! $bookingPage) {
            $v = ((array) ($r->setting('section_videos') ?: []))[$s['type'] ?? ''] ?? null;
        }
        if (! $v || empty($v['video']) || ! $disk->exists((string) $v['video'])) {
            return null;
        }
        return ['video' => $disk->url($v['video']), 'poster' => ! empty($v['poster']) && $disk->exists((string) $v['poster']) ? $disk->url($v['poster']) : null];
    }

    /** Room and cottage photos, when the venue has accommodation. */
    private static function stayPhotos(Restaurant $r): array
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('stay_types')) {
                return [];
            }
            $out = [];
            foreach (\Illuminate\Support\Facades\DB::table('stay_types')->where('restaurant_id', $r->id)->limit(12)->get() as $row) {
                foreach (['photo', 'photos'] as $col) {
                    $v = $row->{$col} ?? null;
                    $out = array_merge($out, is_string($v) && str_starts_with(trim($v), '[') ? (array) json_decode($v, true) : array_filter([(string) $v]));
                }
            }
            return array_values(array_filter($out, 'is_string'));
        } catch (\Throwable) {
            return [];
        }
    }

    public static function photoUrl(string $path): string
    {
        return $path !== '' ? Storage::disk('public')->url($path) : '';
    }

    /**
     * Where the venue is, for BookSuite's own map: [lat, lng] from its postcode (looked up once with the free
     * UK postcode service, then kept with the venue), or null when there's no postcode or it can't be found.
     */
    public static function coords(Restaurant $r): ?array
    {
        $pc = strtoupper(preg_replace('/\s+/', '', (string) $r->postcode));
        if ($pc === '' || ! preg_match('/^[A-Z]{1,2}[0-9][0-9A-Z]?[0-9][A-Z]{2}$/', $pc)) {
            return null;
        }
        $geo = $r->setting('site_geo');
        if (is_array($geo) && ($geo['pc'] ?? '') === $pc) {
            return isset($geo['lat'], $geo['lng']) ? [(float) $geo['lat'], (float) $geo['lng']] : null;
        }
        if (\Illuminate\Support\Facades\Cache::has('site_geo_miss_' . $pc)) {
            return null;
        }
        try {
            $res = \Illuminate\Support\Facades\Http::timeout(3)->get('https://api.postcodes.io/postcodes/' . rawurlencode($pc));
            $lat = $res->ok() ? $res->json('result.latitude') : null;
            $lng = $res->ok() ? $res->json('result.longitude') : null;
        } catch (\Throwable $e) {
            $lat = $lng = null;
        }
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            \Illuminate\Support\Facades\Cache::put('site_geo_miss_' . $pc, 1, now()->addDay());
            return null;
        }
        $settings = $r->settings ?? [];
        $settings['site_geo'] = ['pc' => $pc, 'lat' => round((float) $lat, 6), 'lng' => round((float) $lng, 6)];
        $r->forceFill(['settings' => $settings])->saveQuietly();
        return [(float) $lat, (float) $lng];
    }

    /** The first photo to fall back on when a section has none. */
    public static function anyPhoto(Restaurant $r): string
    {
        $lib = self::library($r);
        return $lib[0]['url'] ?? '';
    }

    /** Where a BookSuite page lives, for buttons and menu entries. */
    public static function target(Restaurant $r, string $key): ?string
    {
        return match ($key) {
            'book' => $r->takesTables() ? route('public.book', $r) : null,
            'stay' => self::has($r, 'stays') ? route('public.stay.search', $r) : null,
            'menu' => route('public.menu', $r),
            'order' => self::has($r, 'ordering') ? route('public.order', [$r, 'site' => 1]) : null,
            'vouchers' => $r->allows('vouchers') ? route('public.vouchers', $r) : null,
            'events' => $r->allows('events') ? route('public.events', $r) : null,
            'spa' => self::has($r, 'leisure') ? route('public.leisure', $r) : null,
            'packages' => self::has($r, 'packages') ? route('public.packages', $r) : null,
            'shop' => self::has($r, 'shop') ? route('public.shop', $r) : null,
            'account' => \App\Http\Controllers\Public\AccountController::accountsOn($r) ? route('public.account', $r) : null,
            'groups' => $r->takesTables() || $r->allows('occasions') || $r->allows('functions') || $r->allows('weddings') ? route('public.groups', $r) : null,
            default => null,
        };
    }

    /** A business that's all appointments (a hair salon, a beauty room): no tables, no rooms, only Hair & beauty. */
    public static function salonOnly(Restaurant $r): bool
    {
        return ! $r->takesTables() && ! self::has($r, 'stays') && self::has($r, 'leisure') && \App\Support\Leisure::enabled($r) === ['salon'];
    }

    /** A button's words: "Book an appointment" for a salon's spa page, otherwise the usual. */
    public static function label(Restaurant $r, string $key): string
    {
        if ($key === 'spa' && self::salonOnly($r)) {
            return __('Book an appointment');
        }
        // A venue can name its events button itself (a pottery studio's classes: "Book a class").
        if ($key === 'events' && trim((string) $r->setting('events_label')) !== '') {
            return mb_substr(trim((string) $r->setting('events_label')), 0, 30);
        }
        // A wedding venue can call its enquiry page what suits it ("Enquire").
        if ($key === 'groups' && trim((string) $r->setting('groups_label')) !== '') {
            return mb_substr(trim((string) $r->setting('groups_label')), 0, 30);
        }
        if ($key === 'account') {
            return __('Your account');
        }
        if ($key === 'checkout') {
            return __('Checkout');
        }
        return __(self::BUTTONS[$key] ?? $key);
    }

    /** A link to a page of the site: "/contact" on the venue's address, /r/{slug}/site/contact elsewhere. */
    public static function pageUrl(Restaurant $r, string $slug, bool $onHost): string
    {
        return $onHost ? '/' . $slug : route('public.site', [$r, $slug === '' ? null : $slug]);
    }

    /** The address guests use: own domain when it's checked, else the BookSuite address. */
    public static function address(Restaurant $r): ?string
    {
        $d = (string) $r->setting('site_domain');
        if ($d !== '' && $r->setting('site_domain_ok')) {
            return 'https://' . $d;
        }
        return $r->ownAddress();
    }

    /** "www.example.co.uk" from whatever was typed: no scheme, path, port or trailing dot. */
    public static function cleanDomain(string $v): string
    {
        $v = strtolower(trim($v));
        $v = preg_replace('#^[a-z]+://#', '', $v);
        $v = preg_replace('#[/?:\#].*$#', '', $v);
        return rtrim($v, '.');
    }

    public static function validDomain(string $d): bool
    {
        $base = parse_url(config('booksuite.app_url'), PHP_URL_HOST);
        $site = parse_url(config('booksuite.site_url'), PHP_URL_HOST);
        return (bool) preg_match('/^(?=.{4,190}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $d)
            && ! filter_var($d, FILTER_VALIDATE_IP)
            && ! ($base && ($d === $base || str_ends_with($d, '.' . $base)))
            && ! ($site && ($d === $site || str_ends_with($d, '.' . $site)));
    }

    /** The addresses this server answers on: what a domain must point to. */
    public static function serverIps(): array
    {
        $base = parse_url(config('booksuite.app_url'), PHP_URL_HOST);
        $ips = $base ? (gethostbynamel($base) ?: []) : [];
        if ($extra = config('booksuite.server_ip')) {
            $ips[] = $extra;
        }
        return array_values(array_unique($ips));
    }

    /** Has the server's certificate script set up a secure certificate for this address? */
    public static function secure(string $host): bool
    {
        static $ready = null;
        if ($ready === null) {
            $f = storage_path('app/site-certs.txt');
            $ready = is_readable($f) ? array_filter(array_map('trim', file($f))) : [];
        }
        return in_array(strtolower($host), $ready, true);
    }

    /** Does the domain point here? [ok, what we found]. */
    public static function checkDns(string $domain): array
    {
        $want = self::serverIps();
        $found = @gethostbynamel($domain) ?: [];
        $cname = '';
        foreach (@dns_get_record($domain, DNS_CNAME) ?: [] as $rec) {
            $cname = rtrim((string) ($rec['target'] ?? ''), '.');
        }
        $ok = $want && $found && ! array_diff($found, $want);
        return [$ok, $found, $cname];
    }
}
