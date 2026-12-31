<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;

class Restaurant extends Model
{
    use Billable;

    protected $guarded = ['id', 'stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready', 'comped', 'source', 'features'];

    /** Features that can be switched on or off for each restaurant, by plan or by BookSuite staff. */
    public const FEATURES = [
        'floor' => ['Live floor plan', 'The floor plan view and table statuses'],
        'guests' => ['Guest profiles', 'Guest list, profiles, tags and notes'],
        'export' => ['Guest data export', 'Downloading the guest list'],
        'deposits' => ['Deposits', 'Card deposits on bookings'],
        'sms' => ['Text messages', 'Confirmations, reminders and alerts by text'],
        'waitlist' => ['Waitlist', 'Waitlist and offers when tables free up'],
        'events' => ['Ticketed events', 'Events, tickets and group enquiries'],
        'vouchers' => ['Gift vouchers', 'Selling and redeeming vouchers'],
        'reports' => ['Reports', 'Covers, no-shows and sources'],
        'ordering' => ['Ordering', 'Ordering at the table and for collection, and the orders board'],
        'delivery' => ['Delivery', 'Delivery orders with postcode zones'],
        'kiosk' => ['Kiosk', 'Self-serve kiosk and order-number screen'],
        'tips' => ['Tips, rota and staff', 'Tips, service charge, staff profiles and the rota'],
        'boards' => ['Menu screens', 'Digital menu boards on TV screens'],
        'pos' => ['Till (POS)', 'Bills, staff PINs and the audit log'],
        'stock' => ['Stock', 'Stock items, recipes and stock orders'],
        'stays' => ['Accommodation (module)', 'Rooms, cottages, glamping and pitches: booking, calendar, housekeeping and calendar sync'],
        'lets' => ['Holiday lets (module)', 'Holiday cottages and letting agencies: property search and pages, short breaks, a rates calendar, owners, commission and statements, and website widgets'],
        'weddings' => ['Weddings (module)', 'Weddings from enquiry to the big day: proposals, a portal where couples pay, choose add-ons and keep their guest list, checklist and budget, a floor and seating planner, and event orders for each team'],
        'functions' => ['Conferencing (module)', 'Conferences, meetings and functions: function rooms and layouts, meals, refreshments and equipment hire, packages, proposals clients accept and pay online, and function sheets'],
        'loyalty' => ['Loyalty (module)', 'Loyalty cards: stamps, points or both, printed cards or cards in the guest’s online account, earned at the till, on online orders and stays, and rewards taken at the till'],
        'members' => ['Memberships (module)', 'Membership plans, subscriptions and renewals, and a password-protected account for members and anyone who books'],
        'spa' => ['Spa (module)', 'Treatments, therapists, treatment rooms and the thermal suite, with its own calendar and online booking'],
        'golf' => ['Golf (module)', 'Tee times across one or more courses, lessons, simulators and bays'],
        'facilities' => ['Facilities (module)', 'Tennis, padel and squash courts, archery and shooting, the gym, pool and classes'],
        'activities' => ['Activities (module)', 'Fishing, bikes, guided walks, paddleboarding and other bookable activities'],
        'website' => ['Website (module)', 'The venue’s own website: templates, pages and sections, photos, menu highlights and booking built in, at its BookSuite address or its own domain'],
        'assistant' => ['AI assistant (extra)', 'Answers guests in the website chat and by text, checks tables and rooms, and hands over to staff'],
    ];

    public const DEFAULTS = [
        'interval' => 15,
        'dur_small' => 90,    // 1–2 people, minutes
        'dur_mid' => 105,     // 3–4
        'dur_large' => 120,   // 5+
        'max_party' => 8,
        'lead' => 60,         // minutes' notice
        'days_ahead' => 60,
        'auto_confirm' => true,
        'pacing' => 0,        // max covers arriving per slot, 0 = no limit
        'policy' => '',
        'deposit_on' => false,
        'deposit_pp' => 1000, // pence per person
        'deposit_from' => 6,
        'refund_hours' => 48,
        'email_reminders' => true,
        'sms_reminders' => false,
        'reminder_hours' => 0, // 0 = the day before
        'vouchers_on' => false,
        'voucher_amounts' => '25,50,75,100',
        'voucher_custom' => true,
        'voucher_months' => 12,
        'voucher_experiences' => '',
        'ordering_on' => false,
        'collection_on' => false,
        'order_pay' => 'online', // online | later | either
        'collection_lead' => 20,
        'delivery_on' => false,
        'tips_on' => false, 'tips_staff' => false, 'tips_presets' => '10, 12.5, 15', 'tips_amounts' => '2, 5, 10', 'tips_thanks' => '', 'tips_policy' => '',
        'service_on' => false, 'service_percent' => 12.5, 'service_min_party' => 6, 'service_optional' => true,
        'kiosk_on' => false, 'kiosk_pay' => 'counter', 'kiosk_dine' => 'ask', 'kiosk_idle' => 90, 'kiosk_token' => null,
        'delivery_lead' => 45,
        'delivery_zones' => [],
        'order_note' => '',
        'order_layout' => 'auto',
        'subdomain' => '',
        'order_button' => 'Order online',
        'order_times' => 'booking',
        'order_hours' => [],
        'order_interval' => 15,
        'privacy_url' => '',
        'privacy_text' => '',
        'terms_url' => '',
        'terms_text' => '',
        'policy_agree' => 'deposit', // never | deposit | always: when guests must tick to agree to the booking policy
        'marketing_wording' => '',
        'legal_name' => '',
        'company_no' => '',
        'vat_number' => '',
        'registered_address' => '',
        'allergy_statement' => '',
        'access' => [],
        'access_notes' => '',
        'pos_lock_minutes' => 2,
        'pos_service_percent' => 0,
        'pos_staff_discount' => false, // staff (not managers) may give discounts without a manager PIN
        'notify_email' => '',
        'ask_marketing' => true,
        'after_visit' => false,  // thank-you email the morning after a visit
        'review_url' => '',      // e.g. the restaurant's Google review link
        'w_on_brand' => '',   // text on header and buttons; empty = pick automatically
        'w_text' => '#2b2f27', // main text in the booking form
        'w_muted' => '#6f7468', // small print and hints
        // Rooms & stays
        'stays_on' => false,            // guests can book rooms online
        'stays_pay' => 'deposit',       // deposit | full | guarantee | arrival
        'stays_deposit' => 'night',     // night (first night) | percent
        'stays_deposit_percent' => 25,
        'stays_cancel_days' => 7,       // free cancellation up to this many days before arrival
        'stays_noshow' => 'night',      // what a guaranteed card is charged for a no-show or late cancellation: night | full | none
        'stays_checkin' => '15:00',
        'stays_checkout' => '11:00',
        'stays_ahead_days' => 365,
        'stays_reminder_days' => 2,
        'stays_policy' => null,
        'stays_rules' => null,
        'assistant_name' => null,         // e.g. "Lantern"; blank uses the restaurant's name
        'assistant_sms' => false,         // also answer incoming texts
        'assistant_notes' => null,        // what the owner wants it to know: parking, dogs, dress code…
        'chat_on' => true,                // the chat bubble on the booking pages
        'stays_dining' => true,          // offer a table in the restaurant when booking a room
        'stays_pet_fee' => 0,            // charged per dog per stay (pence)
        'stays_requests' => "Ground floor if possible\nQuiet room\nTwin beds\nEarly check-in\nArriving late\nCelebrating a birthday\nCelebrating an anniversary\nStep-free access",
        'stays_room_service' => false,   // guests can order food to their room from their booking page
        'stays_room_service_note' => null,
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'online_enabled' => 'boolean',
            'connect_ready' => 'boolean',
            'comped' => 'boolean',
            'features' => 'array',
            'trial_ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Restaurant $r) {
            if (! $r->slug) {
                $base = Str::slug($r->name) ?: 'restaurant';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $r->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** One setting, falling back to the default. */
    /** Text colour that reads well on the brand colour, unless the venue chose one. */
    public function brandInk(): string
    {
        $set = $this->setting('w_on_brand');
        if (is_string($set) && preg_match('/^#[0-9a-fA-F]{6}$/', $set)) {
            return $set;
        }
        return self::luminance($this->brand_colour ?: '#5f6d52') > 0.45 ? '#1f2420' : '#ffffff';
    }

    /** CSS custom properties for the booking page and widget. */
    public function widgetVars(): string
    {
        $hex = fn ($v, $d) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $d;
        $brand = $hex($this->brand_colour, '#5f6d52');
        return '--brand:' . $brand . ';--brand-soft:' . $brand . '1f;--brand-ink:' . $this->brandInk()
            . ';--w-text:' . $hex($this->setting('w_text'), '#2b2f27') . ';--w-muted:' . $hex($this->setting('w_muted'), '#6f7468') . ';';
    }

    /** Wedding colours: a pale blue page and a deep teal for buttons and headings, unless the venue chose its own. */
    public function weddingColours(): array
    {
        $hex = fn ($v, $d) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $d;
        return ['bg' => $hex($this->setting('wedding_bg'), '#dde9f1'), 'accent' => $hex($this->setting('wedding_accent'), '#367a92')];
    }

    /** CSS variables for a wedding page: the brand colour becomes the wedding accent. */
    public function weddingVars(): string
    {
        $c = $this->weddingColours();
        return '--brand:' . $c['accent'] . ';--brand-soft:' . $c['accent'] . '1f;--brand-ink:#ffffff;--wd-bg:' . $c['bg'] . ';--wd-acc:' . $c['accent'] . ';--w-text:#2b3a40;--w-muted:#5d6f76;';
    }

    public static function luminance(string $hex): float
    {
        $c = array_map(function ($x) {
            $x = hexdec($x) / 255;
            return $x <= 0.03928 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    public function setting(string $key): mixed
    {
        return ($this->settings ?? [])[$key] ?? self::DEFAULTS[$key] ?? null;
    }

    public function allSettings(): array
    {
        return array_merge(self::DEFAULTS, $this->settings ?? []);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function stayTypes() { return $this->hasMany(StayType::class)->orderBy('sort')->orderBy('id'); }
    public function stayOwners() { return $this->hasMany(StayOwner::class)->orderBy('name'); }
    public function stayUnits() { return $this->hasMany(StayUnit::class)->orderBy('sort')->orderBy('name'); }
    public function stayExtras() { return $this->hasMany(StayExtra::class)->orderBy('sort')->orderBy('id'); }
    public function stays() { return $this->hasMany(Stay::class); }
    public function spaResources() { return $this->hasMany(SpaResource::class); }
    public function spaServices() { return $this->hasMany(SpaService::class); }
    public function spaAppointments() { return $this->hasMany(SpaAppointment::class); }
    public function functionSpaces() { return $this->hasMany(FunctionSpace::class)->orderBy('sort')->orderBy('name'); }
    public function functionExtras() { return $this->hasMany(FunctionExtra::class)->orderBy('kind')->orderBy('sort')->orderBy('name'); }
    public function functionPackages() { return $this->hasMany(FunctionPackage::class)->orderBy('name'); }
    public function functionBookings() { return $this->hasMany(FunctionBooking::class); }
    public function loyaltyCards() { return $this->hasMany(LoyaltyCard::class); }
    public function membershipPlans() { return $this->hasMany(MembershipPlan::class)->orderBy('sort')->orderBy('name'); }
    public function memberships() { return $this->hasMany(Membership::class); }
    public function stayPromos() { return $this->hasMany(StayPromo::class)->orderByDesc('active')->orderBy('name'); }
    public function stayPackages() { return $this->hasMany(StayPackage::class)->orderBy('sort')->orderBy('id'); }

    /** The quick special requests guests can tick when booking a room. */
    public function stayRequestOptions(): array
    {
        $list = array_key_exists('stays_requests', $this->settings ?? []) ? $this->settings['stays_requests'] : $this->defaultStayRequests();
        return array_values(array_filter(array_map(fn ($x) => mb_substr(trim($x), 0, 60), preg_split('/\r?\n/', (string) $list))));
    }

    /** Whole places to stay (cottages, lodges, pods…) rather than rooms in a hotel or inn. */
    public function selfCatering(): bool
    {
        $kinds = \App\Support\SiteBuilder::stayTypes($this)->pluck('kind')->unique()->all();
        return $kinds && ! array_intersect($kinds, ['room', 'dorm']);
    }

    /** Requests that fit the kind of place: rooms in a hotel, or a whole cottage or lodge. */
    public function defaultStayRequests(): string
    {
        return $this->selfCatering()
            ? "Early arrival if possible\nLate departure if possible\nTravelling with a baby\nCelebrating a birthday\nCelebrating an anniversary\nStep-free access\nParking for two cars\nFirst time in the area"
            : self::DEFAULTS['stays_requests'];
    }

    public function tills()
    {
        return $this->hasMany(Till::class)->orderBy('sort')->orderBy('id');
    }

    /** The first till. Made the first time it's needed, so every restaurant has one. */
    public function mainTill(): Till
    {
        return $this->tills()->first() ?? $this->tills()->create(['name' => 'Main till', 'sort' => 0]);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function areas(): HasMany { return $this->hasMany(Area::class)->orderBy('sort'); }
    public function tables(): HasMany { return $this->hasMany(Table::class)->orderBy('sort')->orderBy('name'); }
    public function combos(): HasMany { return $this->hasMany(TableCombo::class)->orderBy('max_covers'); }
    public function waitlist(): HasMany { return $this->hasMany(WaitlistEntry::class)->orderBy('date')->orderBy('created_at'); }
    public function events(): HasMany { return $this->hasMany(Event::class)->orderBy('starts_at'); }
    public function periods(): HasMany { return $this->hasMany(ServicePeriod::class)->orderBy('weekday')->orderBy('first_booking'); }
    public function closures(): HasMany { return $this->hasMany(Closure::class)->orderBy('date'); }
    public function guests(): HasMany { return $this->hasMany(Guest::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function menus(): HasMany { return $this->hasMany(Menu::class)->orderBy('sort')->orderBy('id'); }

    /** The products "menu": goods sold as they are, in categories. Made the first time it's needed. */
    public function productsMenu(): Menu
    {
        $m = $this->menus()->where('kind', 'products')->first();
        if (! $m) {
            $m = new Menu(['name' => 'Shop', 'kind' => 'products', 'visible' => true, 'sort' => (int) $this->menus()->max('sort') + 1]);
            $m->restaurant_id = $this->id;
            $m->save();
        }
        return $m;
    }
    /** Products live in one hidden section of the products menu; collections group them for guests. */
    public function productsSection(): MenuSection
    {
        $m = $this->productsMenu();
        return $m->sections()->orderBy('sort')->first() ?? $m->sections()->create(['name' => 'All products', 'sort' => 0]);
    }
    public function collections(): HasMany { return $this->hasMany(Collection::class)->orderBy('sort')->orderBy('id'); }
    public function shops(): HasMany { return $this->hasMany(Shop::class)->orderBy('sort')->orderBy('id'); }
    public function menuItems(): HasMany { return $this->hasMany(MenuItem::class); }

    /** Registered for VAT (or the local sales tax): receipts and reports show the tax in prices. Yes unless they say not. */
    public function vatRegistered(): bool
    {
        return $this->setting('vat_registered') !== false;
    }
    public function menuPrints(): HasMany { return $this->hasMany(MenuPrint::class); }
    public function stockItems(): HasMany { return $this->hasMany(StockItem::class); }
    public function suppliers(): HasMany { return $this->hasMany(Supplier::class); }
    public function purchaseOrders(): HasMany { return $this->hasMany(PurchaseOrder::class); }
    public function stockCounts(): HasMany { return $this->hasMany(StockCount::class); }
    public function vouchers(): HasMany { return $this->hasMany(Voucher::class); }
    public function enquiries(): HasMany { return $this->hasMany(Enquiry::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function posStaff(): HasMany { return $this->hasMany(PosStaff::class); }
    public function checks(): HasMany { return $this->hasMany(Check::class); }
    public function tickets(): HasMany { return $this->hasMany(Ticket::class); }

    /** Orders can be paid online only with Stripe connected. */
    /** Service charge for a new bill with this many covers, as a percentage. */
    public function servicePercentFor(int $covers): float
    {
        if (! $this->setting('service_on')) {
            return (float) $this->setting('pos_service_percent');
        }
        $min = (int) $this->setting('service_min_party');
        return $min === 0 || $covers >= $min ? (float) $this->setting('service_percent') : 0.0;
    }

    /** The line guests see about service charge, or null. */
    public function serviceNote(): ?string
    {
        if (! $this->setting('service_on') || ! (float) $this->setting('service_percent')) {
            return null;
        }
        $p = rtrim(rtrim(number_format((float) $this->setting('service_percent'), 2), '0'), '.');
        $min = (int) $this->setting('service_min_party');
        return ($this->setting('service_optional') ? 'A discretionary ' : 'A ') . $p . '% service charge is added' . ($min ? ' for tables of ' . $min . ' or more' : '') . '. All of it goes to the team.';
    }

    /** Tip choices as numbers, e.g. [10, 12.5, 15]. */
    public function tipList(string $key): array
    {
        return collect(preg_split('/[\s,;]+/', (string) $this->setting($key)))->map(fn ($v) => (float) $v)->filter(fn ($v) => $v > 0 && $v <= 100)->unique()->take(4)->values()->all();
    }

    public function takesTips(): bool
    {
        return (bool) $this->setting('tips_on') && $this->takesOrderPayments();
    }

    /** How guests pay at the kiosk: counter | card | either. Card needs Stripe. */
    public function kioskPay(): string
    {
        $p = (string) $this->setting('kiosk_pay');
        return in_array($p, ['card', 'either'], true) && $this->takesOrderPayments() ? $p : 'counter';
    }

    public static function byKioskToken(string $token): ?self
    {
        return strlen($token) >= 24 ? self::where('settings->kiosk_token', $token)->first() : null;
    }

    public function kioskUrl(): ?string
    {
        return $this->setting('kiosk_token') ? route('public.kiosk', $this->setting('kiosk_token')) : null;
    }

    public function takesOrderPayments(): bool
    {
        return $this->connect_ready && app(\App\Services\Payments::class)->enabled($this);
    }

    public function ordersOpen(string $type): bool
    {
        $flag = ['table' => 'ordering_on', 'collection' => 'collection_on', 'delivery' => 'delivery_on', 'kiosk' => 'kiosk_on'][$type] ?? 'collection_on';
        if (! $this->allows('ordering') || ! $this->setting($flag)) {
            return false;
        }
        if (in_array($type, ['delivery', 'kiosk'], true) && ! $this->allows($type)) {
            return false;
        }
        if ($type === 'kiosk') {
            return (bool) $this->setting('kiosk_token');
        }
        if ($type === 'delivery' && ! $this->deliveryZones()) {
            return false;
        }
        return $this->setting('order_pay') === 'later' || $this->takesOrderPayments();
    }

    /** Collection times for today: every 15 minutes inside today's service periods, after the lead time. */
    public function collectionSlots(): array
    {
        return $this->orderSlots((int) $this->setting('collection_lead'));
    }

    /** Delivery times for today, after the delivery notice. */
    public function deliverySlots(): array
    {
        return $this->orderSlots((int) $this->setting('delivery_lead'));
    }

    /** Delivery zones: [['name', 'areas' => ['CA1', 'CA2 7', 'CA'], 'fee' => pence, 'min' => pence, 'free' => pence|0]]. */
    public function deliveryZones(): array
    {
        $out = [];
        foreach ((array) $this->setting('delivery_zones') as $z) {
            $areas = array_values(array_filter(array_map([self::class, 'cleanArea'], preg_split('/[,;\n]+/', (string) ($z['areas'] ?? '')))));
            if ($areas) {
                $out[] = ['name' => (string) ($z['name'] ?? 'Delivery'), 'areas' => $areas, 'fee' => (int) ($z['fee'] ?? 0), 'min' => (int) ($z['min'] ?? 0), 'free' => (int) ($z['free'] ?? 0)];
            }
        }
        return $out;
    }

    public static function cleanArea(string $a): string
    {
        $a = strtoupper(trim(preg_replace('/\s+/', ' ', $a)));
        // UK areas (CA, CA1, CA1 2), Irish routing keys (A65, D6W), or the start of any other postcode.
        return preg_match('/^[A-Z]{1,2}(\d[A-Z\d]?( \d)?)?$/', $a) || preg_match('/^[A-Z0-9]{1,6}( [A-Z0-9]{1,2})?$/', $a) ? $a : '';
    }

    /** "ca12ab" → "CA1 2AB", or null if it isn't a UK postcode. */
    public static function cleanPostcode(string $p): ?string
    {
        $p = strtoupper(preg_replace('/\s+/', '', $p));
        return preg_match('/^([A-Z]{1,2}\d[A-Z\d]?)(\d[A-Z]{2})$/', $p, $m) ? $m[1] . ' ' . $m[2] : null;
    }

    /** The first zone that covers a postcode: whole area (CA), district (CA1) or sector (CA1 2). */
    public function deliveryZoneFor(string $postcode): ?array
    {
        $pc = \App\Support\Region::postcode($postcode, $this);
        if (! $pc) {
            return null;
        }
        [$out, $in] = array_pad(explode(' ', $pc, 2), 2, '');
        $letters = preg_replace('/\d.*/', '', $out);
        foreach ($this->deliveryZones() as $z) {
            foreach ($z['areas'] as $a) {
                if (str_contains($a, ' ')) {
                    [$ao, $as] = explode(' ', $a);
                    if ($ao === $out && $in !== '' && $as === $in[0]) { return $z; }
                } elseif (preg_match('/\d/', $a)) {
                    if ($a === $out) { return $z; }
                } elseif ($a === $letters) {
                    return $z;
                }
            }
        }
        return null;
    }

    public static function deliveryFee(array $zone, int $itemsPence): int
    {
        return $zone['free'] > 0 && $itemsPence >= $zone['free'] ? 0 : $zone['fee'];
    }

    /** Today's order times that staff have blocked because they're too busy (cleared the next day). */
    public function blockedOrderTimes(): array
    {
        $b = (array) $this->setting('order_blocked');
        return ($b['date'] ?? '') === $this->wallNow()->format('Y-m-d') ? array_values((array) ($b['times'] ?? [])) : [];
    }

    /** Every order time left today, blocked or not, for the staff list. */
    public function orderTimesToday(): array
    {
        return $this->rawOrderSlots(0);
    }

    private function orderSlots(int $lead): array
    {
        return array_values(array_diff($this->rawOrderSlots($lead), $this->blockedOrderTimes()));
    }

    /**
     * The days guests can order for, and each day's times: ['2026-12-20' => ['10:00', '10:15', …]].
     * Today plus the days ahead the business allows (a shop can allow more), less closed dates, days
     * with no times, and anything inside the notice (a shop can ask for more notice, e.g. 24 hours for hampers).
     */
    public function orderDays(string $type = 'collection', ?Shop $shop = null): array
    {
        $lead = (int) $this->setting($type === 'delivery' ? 'delivery_lead' : 'collection_lead');
        if ($shop && $shop->notice_hours) { $lead = max($lead, (int) $shop->notice_hours * 60); }
        $ahead = (int) ($shop && $shop->days_ahead !== null ? $shop->days_ahead : $this->setting('order_days_ahead'));
        $ahead = max($ahead, intdiv($lead, 1440) + ($lead % 1440 ? 1 : 0)); // enough days to get past the notice
        $now = $this->wallNow();
        $cut = (string) $this->setting('order_cutoff');
        $out = [];
        for ($i = 0; $i <= min(90, $ahead); $i++) {
            $date = $now->addDays($i)->format('Y-m-d');
            if ($this->orderClosedOn($date)) { continue; }
            if ($i === 0 && $cut !== '' && $now->format('H:i') >= $cut) { continue; }
            $slots = $this->rawOrderSlots($lead, $date);
            if ($i === 0) { $slots = array_values(array_diff($slots, $this->blockedOrderTimes())); }
            if ($slots) { $out[$date] = $slots; }
        }
        return $out;
    }

    /** Days a parcel can be sent on: weekdays from the next working day, up to 60 days ahead, not on closed dates. */
    /**
     * Days a parcel can be sent on: weekdays, not closed. With a cut-off ("14:00"), today counts while it's before
     * the cut-off; after it, orders roll over to the next working day. Without one, the next working day is first.
     */
    public function dispatchDays(int $ahead = 60, ?string $cutoff = null, int $notice = 0, array $blocks = []): array
    {
        $out = [];
        $now = $this->wallNow();
        $d = $cutoff && preg_match('/^\d{2}:\d{2}$/', $cutoff) && $now->format('H:i') < $cutoff ? $now->startOfDay() : $now->addDay()->startOfDay();
        $skip = max(0, $notice); // working days' notice: the first that many sending days are passed over
        for ($i = 0; $i < $ahead + 40; $i++, $d = $d->addDay()) {
            $ds = $d->format('Y-m-d');
            if ($d->isWeekend() || $this->orderClosedOn($ds) || \App\Models\Shop::blockedOn($blocks, $ds)) { continue; }
            if ($skip > 0) { $skip--; continue; }
            $out[] = $ds;
            if (count($out) >= $ahead) { break; }
        }
        return $out;
    }

    /** Closed for orders that day: one of the dates the business blocked out (a single day or a range). */
    public function orderClosedOn(string $date): ?string
    {
        foreach ((array) $this->setting('order_closed_dates') as $c) {
            $from = (string) ($c['from'] ?? ''); $until = (string) ($c['until'] ?? '') ?: $from;
            if ($from !== '' && $date >= $from && $date <= $until) { return (string) ($c['note'] ?? '') ?: 'Closed'; }
        }
        return null;
    }

    private function rawOrderSlots(int $lead, ?string $date = null): array
    {
        $now = $this->wallNow();
        $today = $date ?? $now->format('Y-m-d');
        if ($this->closures()->whereDate('date', $today)->whereNull('from_time')->whereNull('until_time')->exists()) {
            return [];
        }
        $dow = \Carbon\CarbonImmutable::parse($today, 'UTC')->isoWeekday();
        $earliest = $now->addMinutes(max(5, $lead));
        $out = [];
        // Own collection and delivery times, if the venue has set them; otherwise the table booking hours.
        if ($this->setting('order_times') === 'own') {
            $step = max(5, (int) $this->setting('order_interval') ?: 15);
            foreach ((array) (($this->setting('order_hours') ?? [])[$dow] ?? []) as $w) {
                if (empty($w['from']) || empty($w['until'])) { continue; }
                $t = \Carbon\CarbonImmutable::parse($today . ' ' . $w['from'], 'UTC');
                $end = \Carbon\CarbonImmutable::parse($today . ' ' . $w['until'], 'UTC');
                for (; $t->lte($end); $t = $t->addMinutes($step)) {
                    if ($t->gte($earliest)) { $out[$t->format('H:i')] = true; }
                }
            }
            ksort($out);
            return array_keys($out);
        }
        foreach ($this->periods()->where('weekday', $dow)->orderBy('first_booking')->get() as $p) {
            $t = \Carbon\CarbonImmutable::parse($today . ' ' . $p->first_booking, 'UTC');
            $end = \Carbon\CarbonImmutable::parse($today . ' ' . $p->last_booking, 'UTC')->addMinutes(60);
            for (; $t->lte($end); $t = $t->addMinutes(15)) {
                if ($t->gte($earliest)) {
                    $out[$t->format('H:i')] = true;
                }
            }
        }
        return array_keys($out);
    }
    public function setMenus(): HasMany { return $this->menus()->where('is_set', true); }

    /** Gift vouchers can be sold online: switched on, on a plan that has them, and paid into the restaurant's Stripe. */
    public function sellsVouchers(): bool
    {
        return (bool) $this->setting('vouchers_on') && $this->allows('vouchers') && $this->connect_ready && app(\App\Services\Payments::class)->enabled($this);
    }

    /** Show gift vouchers to guests: on sale, or a demo business showing what the page looks like (no payment). */
    public function showsVouchers(): bool
    {
        return $this->sellsVouchers() || ((bool) $this->setting('vouchers_on') && $this->allows('vouchers') && \App\Support\DemoReset::has($this));
    }

    /** Fixed amounts in pence, e.g. [2500, 5000, 10000]. */
    public function voucherAmounts(): array
    {
        return collect(explode(',', (string) $this->setting('voucher_amounts')))->map(fn ($x) => (int) round((float) trim($x) * 100))->filter(fn ($p) => $p >= 500 && $p <= 100000)->unique()->sort()->values()->all();
    }

    /** Experiences: [[title, pence], ...] from lines like "Afternoon tea for two | 45". */
    public function voucherExperiences(): array
    {
        return collect(preg_split('/\R/', (string) $this->setting('voucher_experiences')))->map(function ($line) {
            $parts = array_map('trim', explode('|', $line));
            return count($parts) === 2 && $parts[0] !== '' && is_numeric($parts[1]) && $parts[1] >= 5 ? [mb_substr($parts[0], 0, 120), (int) round($parts[1] * 100)] : null;
        })->filter()->values()->all();
    }

    public function menuUrl(): string { return route('public.menu', $this); }

    /** Whether the restaurant can use BookSuite right now (trial, subscription, or granted). */
    public function hasAccess(): bool
    {
        return $this->comped
            || ($this->trial_ends_at && $this->trial_ends_at->isFuture())
            || $this->subscribed('default');
    }

    /** The plan whose features apply now. Trials get everything so venues can try it all. */
    public function plan(): string
    {
        if ($this->trial_ends_at && $this->trial_ends_at->isFuture()) {
            return 'pro';
        }
        if ($paid = $this->subscribedPlan()) {
            return $paid;
        }
        if ($this->comped) {
            return config('booksuite.comped_plan', 'growth');
        }
        return 'starter';
    }

    /** The plan this business pays for: its own running subscription (trial or not), or the Pro plan of the venue in its group that covers it; null with neither. */
    public function subscribedPlan(): ?string
    {
        return $this->ownPlan() ?? $this->coveringVenue()?->ownPlan();
    }

    private ?Restaurant $coverCache = null;
    private bool $coverLooked = false;

    /** With no subscription of its own: the venue in its group whose Pro plan pays for it (as an extra venue). */
    public function coveringVenue(): ?Restaurant
    {
        if ($this->coverLooked) {
            return $this->coverCache;
        }
        $this->coverLooked = true;
        if (! $this->group_id || $this->ownPlan()) {
            return null;
        }
        return $this->coverCache = Restaurant::where('group_id', $this->group_id)->where('id', '!=', $this->id)->orderBy('id')->get()
            ->first(fn ($v) => \App\Support\Addons::coversAll($v->ownPlan()));
    }

    /** The plan on this venue's own running subscription; null with none. */
    public function ownPlan(): ?string
    {
        $sub = $this->subscription('default');
        if (! $sub || ! $sub->valid()) {
            return null;
        }
        // With add-on modules the subscription has several prices: the plan is whichever one is a plan price.
        $ids = $sub->items->pluck('stripe_price')->push($sub->stripe_price)->filter()->all();
        foreach (config('booksuite.plans') as $key => $plan) {
            if (array_intersect($ids, array_filter($plan['prices'] ?? []))) {
                return $key;
            }
        }
        return 'growth';
    }

    public function allows(string $feature): bool
    {
        // "leisure": any of the modules that run on the spa, golf and facilities calendar.
        if ($feature === 'leisure') {
            return collect(\App\Support\Modules::LEISURE)->contains(fn ($m) => $this->allows($m));
        }
        // "occasions": the events engine that Conferencing and Weddings both run on.
        if ($feature === 'occasions') {
            return $this->allows('functions') || $this->allows('weddings');
        }
        // Holiday lets runs on the accommodation engine: an agency doesn't need the Accommodation module too.
        if ($feature === 'stays' && $this->allows('lets')) {
            return true;
        }
        $f = $this->features ?? [];
        if (in_array($feature, $f['off'] ?? [], true)) {
            return false;
        }
        if (in_array($feature, $f['on'] ?? [], true)) {
            return true;
        }
        return $this->planAllows($feature);
    }

    /** Takes table bookings. A takeaway, a holiday-let agency or a spa may not. */
    public function takesTables(): bool
    {
        return empty(($this->settings ?? [])['tables_off']);
    }

    /** Where staff land when they open this business: the calendar, or the first thing it does when it has no tables. */
    public function homeUrl(): string
    {
        if ($this->takesTables()) { return route('app.diary', $this); }
        // Ordering comes with every plan, so it's only the home page when collection or delivery is switched on, or nothing else is used.
        $s = $this->settings ?? [];
        if ($this->allows('ordering') && (! empty($s['collection_on']) || ! empty($s['delivery_on']))) { return route('app.orders', $this); }
        if ($this->allows('lets')) { return route('app.lets.index', $this); }
        if ($this->hasAccommodation()) { return route('app.stays.desk', $this); }
        if ($this->allows('weddings') && ! $this->allows('functions')) { return route('app.weddings', $this); }
        if ($this->allows('functions')) { return route('app.functions', $this); }
        if (\App\Support\Modules::areas($this)) { return route('app.spa', $this); }
        if ($this->allows('ordering')) { return route('app.orders', $this); }
        return route('app.hub', $this);
    }

    /** Kinds of event this business can take: conferences and parties with Conferencing, weddings with Weddings. */
    public function eventTypes(): array
    {
        $all = \App\Models\FunctionBooking::TYPES;
        if (! $this->allows('weddings')) { unset($all['wedding']); }
        if (! $this->allows('functions')) { $all = array_intersect_key($all, ['wedding' => 1]); }
        return $all;
    }

    /** The guest-facing page to send people to when there's no table booking page. */
    public function mainPublicUrl(): ?string
    {
        if ($this->allows('ordering') && (! empty(($this->settings ?? [])['collection_on']) || ! empty(($this->settings ?? [])['delivery_on']))) { return route('public.order', $this); }
        if ($this->allows('lets')) { return route('public.properties', $this); }
        if ($this->hasAccommodation()) { return route('public.stay.search', $this); }
        if ($a = \App\Support\Modules::areas($this)) { return route('public.leisure', [$this, $a[0]]); }
        if ($this->allows('occasions')) { return route('public.groups', [$this] + ($this->allows('functions') ? [] : ['kind' => 'wedding'])); }
        return null;
    }

    /** The Accommodation module itself (rooms, front desk, housekeeping), not just the engine Holiday lets uses. */
    public function hasAccommodation(): bool
    {
        $f = $this->features ?? [];
        return ! in_array('stays', $f['off'] ?? [], true) && (in_array('stays', $f['on'] ?? [], true) || $this->planAllows('stays'));
    }

    public function planAllows(string $feature): bool
    {
        return in_array($feature, config('booksuite.plans.' . $this->plan() . '.allows', []), true);
    }

    /** plan | on | off: how BookSuite staff have set a feature for this restaurant. */
    public function featureState(string $feature): string
    {
        $f = $this->features ?? [];
        return in_array($feature, $f['off'] ?? [], true) ? 'off' : (in_array($feature, $f['on'] ?? [], true) ? 'on' : 'plan');
    }

    /** Null means unlimited. BookSuite staff can set a different limit for one restaurant. */
    public function limit(string $what): ?int
    {
        $set = $this->features['limits'][$what] ?? null;
        if ($set !== null && $set !== '') {
            return (int) $set === 0 ? null : (int) $set;
        }
        return config('booksuite.plans.' . $this->plan() . '.limits.' . $what);
    }

    /** Cheapest plan that includes a feature, for upgrade prompts. */
    public static function planFor(string $feature): string
    {
        foreach (config('booksuite.plans') as $key => $plan) {
            if (in_array($feature, $plan['allows'] ?? [], true)) {
                return $plan['name'];
            }
        }
        return 'Pro';
    }

    /** Diners can book online. */
    /** A photo for this restaurant on a hotel's "Eat & drink" list: its booking page photo, or its dining photo. */
    public function diningPhotoUrl(): ?string
    {
        // The dining photo is landscape (cards and tiles); the booking page photo is often tall.
        if ($this->setting('stays_dining_photo')) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($this->setting('stays_dining_photo'));
        }
        return \App\Support\DesignKit::resolve($this, 'booking')['photo'] ?? null;
    }

    /**
     * Where guests of this place can book a table: this venue and the other restaurants in its group, as chosen in
     * the room set-up (all of them that take bookings online, until chosen).
     */
    public function diningOutlets(): \Illuminate\Support\Collection
    {
        $all = collect([$this])->merge($this->group_id ? Restaurant::where('group_id', $this->group_id)->where('id', '!=', $this->id)->orderBy('name')->get() : collect());
        $pick = $this->setting('stays_outlets');
        return $all->filter(fn ($x) => (is_array($pick) ? in_array($x->id, array_map('intval', $pick), true) : true) && $x->isLive())->values();
    }

    public function isLive(): bool
    {
        return $this->online_enabled && $this->hasAccess() && $this->tables()->where('online', true)->exists();
    }

    /**
     * The restaurant's local wall-clock time, as a plain (UTC-labelled) time. Booking times are stored
     * the same way, as local wall-clock times, so they compare directly.
     */
    public function wallNow(): \Carbon\CarbonImmutable
    {
        return \Carbon\CarbonImmutable::parse(now($this->timezone)->format('Y-m-d H:i:s'), 'UTC');
    }

    /** A real (UTC) timestamp as the restaurant's local time, e.g. to know which day a payment fell on. */
    public function wallTime($ts): \Carbon\CarbonImmutable
    {
        return \Carbon\CarbonImmutable::parse($ts)->setTimezone($this->timezone ?: 'Europe/London');
    }

    public function stripeName(): ?string { return $this->name; }
    public function stripeEmail(): ?string { return $this->email ?: $this->users()->wherePivot('role', 'owner')->value('email'); }

    public function publicUrl(): string { return route('public.book', $this); }

    /** The takeaway pages use the Modern (photo beside) look: chosen, or matching a Modern booking page. */
    public function orderModern(): bool
    {
        $l = (string) $this->setting('order_layout');
        if ($l === 'modern' || $l === 'standard') {
            return $l === 'modern';
        }
        return (\App\Support\DesignKit::resolve($this, 'booking')['style']['layout'] ?? '') === 'modern';
    }

    /** The venue's own BookSuite address, e.g. https://saffronandember.booksuite.net, if it has one. */
    public function ownAddress(): ?string
    {
        $sub = (string) $this->setting('subdomain');
        $base = parse_url(config('booksuite.app_url'), PHP_URL_HOST);
        return $sub !== '' && $base ? 'https://' . $sub . '.' . $base : null;
    }

    /** The "first 10 minutes" set-up steps, each with whether it's done and where to do it. */
    public function setupSteps(): array
    {
        $st = $this->settings ?? [];
        return [
            ['done' => (bool) ($this->phone && ($this->address || $this->postcode)), 'title' => 'Add your address and phone', 'why' => 'Shown on your booking page and in guests’ emails.', 'route' => 'app.settings'],
            ['done' => $this->periods()->exists(), 'title' => 'Set your opening hours', 'why' => 'Guests can only book when you’re open.', 'route' => 'app.settings.hours'],
            ['done' => $this->tables()->count() > 0, 'title' => 'Add your tables', 'why' => 'Draw your room so bookings go on the right tables.', 'route' => 'app.floor.edit'],
            ['done' => ! empty($st['rules_saved']), 'title' => 'Check your booking rules', 'why' => 'How long tables are kept, notice needed, reminders.', 'route' => 'app.settings.rules'],
            ['done' => $this->bookings()->exists(), 'title' => 'Make a test booking', 'why' => 'Try it as a guest would, then cancel it.', 'url' => $this->publicUrl()],
            ['done' => ! empty($st['widget_seen']), 'title' => 'Add booking to your website and Google', 'why' => 'Copy your link or widget code.', 'route' => 'app.settings.widget'],
            ['done' => (bool) $this->online_enabled, 'title' => 'Switch on online booking', 'why' => 'Go live when you’re happy.', 'route' => 'app.settings'],
        ];
    }

    public function markSetting(string $key, mixed $value = true): void
    {
        if (($this->settings[$key] ?? null) === $value) {
            return;
        }
        $this->settings = array_merge($this->settings ?? [], [$key => $value]);
        $this->save();
    }

    public const ACCESS = [
        'step_free' => 'Step-free entrance', 'accessible_toilet' => 'Accessible toilet', 'wheelchair_tables' => 'Tables suit wheelchairs', 'hearing_loop' => 'Hearing loop',
        'large_print' => 'Large-print menu', 'dogs' => 'Dogs welcome', 'assistance_dogs' => 'Assistance dogs welcome', 'baby_change' => 'Baby changing', 'high_chairs' => 'High chairs', 'parking' => 'Parking', 'quiet' => 'Quiet area available',
    ];

    public const DPA_VERSION = '2026-12';

    /** The restaurant's own privacy notice: their link, their text hosted by us, or none. */
    public function privacyUrl(): ?string
    {
        return $this->setting('privacy_url') ?: ($this->setting('privacy_text') ? route('public.legal', [$this, 'privacy']) : null);
    }

    /** The booking terms: the business's own (a link or text written in BookSuite), or standard terms built from its settings. */
    public function termsUrl(): ?string
    {
        return $this->setting('terms_url') ?: route('public.legal', [$this, 'terms']);
    }

    /**
     * Standard booking terms for a business that hasn't written its own, put together from how it takes bookings:
     * deposits and payment, cancelling, arrival and departure, and contact details. Shown until it adds its own.
     */
    public function standardTerms(): string
    {
        $n = $this->name;
        $out = [];
        $out[] = 'These terms apply to bookings and orders made with ' . $n . ' online. By booking you agree to them.';
        $out[] = "Your booking\nYour booking is confirmed when you receive a confirmation email from us. Please check the details and tell us straight away if anything is wrong.";
        if (\App\Support\SiteBuilder::has($this, 'stays')) {
            $pay = match ($this->setting('stays_pay')) {
                'full' => 'The full cost of your stay is paid when you book.',
                'guarantee' => 'Your card details are taken to guarantee your booking. Payment is taken in line with these terms.',
                'arrival' => 'Payment for your stay is taken when you arrive.',
                default => 'A deposit of ' . max(1, min(100, (int) $this->setting('stays_deposit_percent'))) . '% is paid when you book. The rest is due before or on arrival.',
            };
            $days = (int) $this->setting('stays_cancel_days');
            $cancel = $days > 0
                ? 'You can cancel free of charge up to ' . $days . ' day' . ($days === 1 ? '' : 's') . ' before you arrive, and any payment is refunded. After that, payments made are not refundable unless we can rebook your stay.'
                : 'Payments for stays are not refundable unless we can rebook your stay.';
            $in = $this->setting('stays_checkin') ?: $this->setting('stay_check_in');
            $outT = $this->setting('stays_checkout') ?: $this->setting('stay_check_out');
            $out[] = "Stays\n" . $pay . ' ' . $cancel . ($in ? ' Check-in is from ' . $in . '.' : '') . ($outT ? ' Please leave by ' . $outT . ' on the day you go.' : '');
            if (trim((string) $this->setting('stays_policy')) !== '') {
                $out[] = trim((string) $this->setting('stays_policy'));
            }
            if (trim((string) $this->setting('stays_rules')) !== '') {
                $out[] = "House rules\n" . trim((string) $this->setting('stays_rules'));
            }
        }
        if ($this->takesTables() || $this->allows('leisure') || $this->allows('events')) {
            $p = trim((string) $this->setting('policy'));
            $out[] = "Tables, appointments and events\n" . ($p !== '' ? $p . ' ' : '') . 'If you can’t make it, please let us know as soon as you can using the link in your confirmation email, so we can offer your place to someone else. Deposits for no-shows or late cancellations may not be refunded.';
        }
        if (\App\Support\SiteBuilder::has($this, 'ordering') || \App\Support\SiteBuilder::has($this, 'shop')) {
            $out[] = "Orders\nPlease check your order before paying. Collection and delivery times are our best estimate. Tell us about any allergies before you order; we can’t guarantee any dish is free from allergens. If something is wrong with your order, contact us and we’ll put it right.";
        }
        if ($this->sellsVouchers()) {
            $out[] = "Gift vouchers\nGift vouchers are valid for " . max(6, (int) $this->setting('voucher_months')) . ' months from purchase and can’t be exchanged for cash.';
        }
        $out[] = "Changes and contact\nTo change or cancel a booking, use the link in your confirmation email or contact us" . ($this->phone ? ' on ' . $this->phone : '') . ($this->email ? ' or at ' . $this->email : '') . '. Your statutory rights are not affected.';
        return implode("\n\n", $out);
    }

    /** "Send me news and offers from …", in the restaurant's own words if set. */
    public function marketingWording(): string
    {
        return $this->setting('marketing_wording') ?: 'Send me news and offers from ' . $this->name . ' by email. I can unsubscribe at any time.';
    }

    /** One line for the bottom of emails and receipts: legal name, address, company and VAT numbers. */
    public function legalLine(): string
    {
        return collect([
            $this->setting('legal_name') ?: $this->name,
            $this->setting('registered_address') ?: collect([$this->address, $this->town, $this->postcode])->filter()->implode(', '),
            $this->setting('company_no') ? 'Company no. ' . $this->setting('company_no') : null,
            $this->vatRegistered() && $this->setting('vat_number') ? 'VAT no. ' . $this->setting('vat_number') : null,
        ])->filter()->implode(' · ');
    }

    public function accessList(): array
    {
        return collect((array) $this->setting('access'))->map(fn ($k) => self::ACCESS[$k] ?? null)->filter()->values()->all();
    }

    /** Whether a guest must tick to accept the booking policy, given the deposit for this booking. */
    /** A starting booking policy built from this restaurant's own rules (under 600 characters). */
    public function samplePolicy(): string
    {
        $hours = (int) $this->setting('refund_hours');
        $lines = ['We hold tables for 15 minutes; after that we may give the table to other guests.',
            'If your plans change, please cancel or change your booking using the link in your confirmation email, at least ' . $hours . ' hours before.'];
        if ($this->setting('deposit_on')) {
            $lines[] = 'Groups of ' . (int) $this->setting('deposit_from') . ' or more pay a deposit of ' . Booking::money((int) $this->setting('deposit_pp')) . ' per person, taken off the bill. It is refunded if you cancel at least ' . $hours . ' hours before; after that it is kept.';
        }
        $lines[] = 'Please tell us about any allergies when you book and again when you order.';
        $lines[] = 'For groups larger than ' . (int) $this->setting('max_party') . ', please contact us.';
        return implode(' ', $lines);
    }

    /** Table lengths by group size: [['upto' => 2, 'minutes' => 90], ..., ['upto' => null, 'minutes' => 120]]. */
    public function durationBands(): array
    {
        $bands = $this->setting('durations');
        if (! is_array($bands) || ! $bands) {
            return [['upto' => 2, 'minutes' => (int) $this->setting('dur_small')], ['upto' => 4, 'minutes' => (int) $this->setting('dur_mid')], ['upto' => null, 'minutes' => (int) $this->setting('dur_large')]];
        }
        return $bands;
    }

    /** How long a table is held for a group of this size, in minutes. */
    public function durationFor(int $party): int
    {
        foreach ($this->durationBands() as $b) {
            if ($b['upto'] === null || $party <= (int) $b['upto']) {
                return max(15, min(720, (int) $b['minutes']));
            }
        }
        return 120;
    }

    public function designs() { return $this->hasMany(Design::class); }
    public function tableBlocks() { return $this->hasMany(TableBlock::class); }

    /** The email design (cached for this request). */
    public function emailDesign(): array
    {
        if (app()->bound('design.preview.email')) {
            return app('design.preview.email');
        }
        return $this->emailDesignCache ??= \App\Support\DesignKit::resolve($this, 'email');
    }

    private ?array $emailDesignCache = null;

    public function emailAccent(): string
    {
        return $this->emailDesign()['style']['accent'];
    }

    /** Inline style for a button in an email, in the email design's colours. */
    public function emailButton(): string
    {
        $s = $this->emailDesign()['style'];
        return 'display:inline-block;background:' . $s['accent'] . ';color:' . $s['accentInk'] . ';text-decoration:none;font-weight:700;padding:12px 22px;border-radius:' . min(14, $s['radius']) . 'px;font-family:' . e($s['bodyFont']);
    }

    public function needsPolicyAgreement(int $depositPence): bool
    {
        if (! trim((string) $this->setting('policy'))) {
            return false;
        }
        return match ($this->setting('policy_agree')) {
            'always' => true,
            'deposit' => $depositPence > 0,
            default => false,
        };
    }

    public function recordConsent(?Guest $guest, ?string $email, bool $given, string $source, ?string $ip = null, ?string $wording = null): void
    {
        \Illuminate\Support\Facades\DB::table('consents')->insert([
            'restaurant_id' => $this->id, 'guest_id' => $guest?->id, 'email' => $email ? mb_substr(strtolower($email), 0, 190) : null, 'given' => $given,
            'wording' => mb_substr($wording ?? ($given ? $this->marketingWording() : 'Unsubscribed from marketing'), 0, 300), 'source' => $source, 'ip' => $ip, 'created_at' => now(),
        ]);
    }
}
