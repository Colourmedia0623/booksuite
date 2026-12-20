<?php

namespace App\Services;

use App\Models\Check;
use App\Models\CheckItem;
use App\Models\MenuItem;
use App\Models\PosAudit;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The till's rules: bills, kitchen tickets, voids and discounts, all written to the audit log. */
class Till
{
    public function audit(Restaurant $r, ?PosStaff $by, string $action, ?Check $check = null, array $details = [], ?PosStaff $approver = null): void
    {
        PosAudit::create([
            'restaurant_id' => $r->id, 'staff_id' => $by?->id, 'approved_by' => $approver?->id,
            'check_id' => $check?->id, 'action' => $action, 'details' => $details ?: null,
        ]);
    }

    /** A manager's PIN, needed when a staff member voids sent food or gives a discount. */
    /** The till (register) this is happening on: set per request from the device's choice. */
    public ?\App\Models\Till $onTill = null;

    /** Set while syncing changes made offline: a manager who already approved on the device. */
    public ?PosStaff $preApproved = null;

    public function approver(Restaurant $r, PosStaff $by, ?string $pin): ?PosStaff
    {
        if ($by->isManager()) {
            return $by;
        }
        if ($this->preApproved && $this->preApproved->restaurant_id === $r->id && $this->preApproved->isManager()) {
            return $this->preApproved;
        }
        $m = $pin ? PosStaff::byPin($r, $pin) : null;
        if (! $m || ! $m->isManager()) {
            throw ValidationException::withMessages(['manager' => 'A manager needs to enter their PIN for this.']);
        }
        return $m;
    }

    public function open(Restaurant $r, PosStaff $by, ?Table $table, int $covers, ?string $name = null): Check
    {
        if ($table && ($existing = $r->checks()->where('table_id', $table->id)->where('status', 'open')->first())) {
            return $existing;
        }
        $lock = 'checks-' . $r->id;
        DB::select('SELECT GET_LOCK(?, 10)', [$lock]);
        try {
            $wall = $r->wallNow();
            $since = now()->subSeconds((int) $wall->startOfDay()->diffInSeconds($wall, true));
            $c = new Check(['status' => 'open', 'discount_pence' => 0, 'table_id' => $table?->id, 'covers' => max(0, min(200, $covers)), 'name' => $name, 'opened_by' => $by->id, 'service_percent' => $r->servicePercentFor(max(0, min(200, $covers)))]);
            $c->restaurant_id = $r->id;
            $c->till_id = $this->onTill?->id;
            $c->number = (int) $r->checks()->where('created_at', '>=', $since)->max('number') + 1;
            if ($table) {
                // Link today's seated or arrived booking for that table, so the bill shows who it is.
                $b = $r->bookings()->where('table_id', $table->id)->whereIn('status', ['seated', 'arrived', 'confirmed'])
                    ->where('starts_at', '<=', $wall->addMinutes(30))->where('ends_at', '>=', $wall->subMinutes(30))->orderByRaw("status = 'seated' desc")->first();
                if ($b) {
                    $c->booking_id = $b->id;
                    $c->name = $c->name ?: $b->name;
                    $c->covers = $c->covers ?: $b->party;
                }
            }
            $c->save();
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        $this->audit($r, $by, 'open', $c, ['table' => $table?->name, 'covers' => $c->covers]);
        return $c;
    }

    /** Add a dish (with its chosen options) to an open bill. Price comes from the menu. */
    public function add(Check $c, PosStaff $by, MenuItem $item, int $qty, array $opts, ?string $notes, ?int $seat = null, ?int $course = null, bool $offline = false): CheckItem
    {
        $this->mustBeOpen($c);
        abort_unless($item->restaurant_id === $c->restaurant_id && $item->price_pence !== null, 422, 'That isn’t on the menu.');
        if (! $item->available && ! $offline) {
            throw ValidationException::withMessages(['item' => $item->name . ' is marked sold out.']);
        }
        // The till numbers option groups as it shows them (a hamper's fill list isn't on it): back to the item's own.
        $keep = $item->tillGroups();
        if (count($keep) !== count((array) $item->options)) {
            $opts = array_values(array_filter(array_map(fn ($p) => is_array($p) && isset($keep[(int) ($p[0] ?? -1)]) ? [$keep[(int) $p[0]], (int) ($p[1] ?? 0)] : null, $opts)));
        }
        // Sold offline: it was sold, so record it even if it's been marked sold out since.
        $pricer = app(Orders::class); $pricer->tillSale = true;
        try { [$lines] = $pricer->price($c->restaurant, [['id' => $item->id, 'qty' => $qty, 'opts' => $opts, 'notes' => $notes]], true, $offline); } finally { $pricer->tillSale = false; }
        $l = $lines[0];
        $new = $c->items()->create([
            'menu_item_id' => $item->id, 'name' => $item->name, 'qty' => $l['qty'], 'unit_pence' => $l['unit_pence'], 'vat_rate' => (float) $item->vat_rate,
            'course' => $crs = (in_array($course, [1, 2, 3, 9], true) ? $course : CheckItem::courseFor($item)), 'options' => $l['options'], 'notes' => $l['notes'],
            // Drinks are poured at the bar, and products (cheese, wine, hampers) are handed over, so neither waits for the kitchen.
            'seat' => $seat ?: null, 'status' => ($now = $crs === 9 || $item->isProduct()) ? 'sent' : 'held', 'sent_at' => $now ? now() : null, 'added_by' => $by->id,
        ]);
        if ($new->status === 'sent') {
            app(Inventory::class)->checkItemsSold($c, [$new], $by->name); // a drink, poured now
        }
        return $new;
    }

    /** A stock product sold as it is (a bottle to take home, a bag of coffee). Goes straight on the bill. */
    public function addProduct(Check $c, PosStaff $by, \App\Models\StockItem $p, int $qty): CheckItem
    {
        $this->mustBeOpen($c);
        abort_unless($p->restaurant_id === $c->restaurant_id && $p->sell_on_till && $p->sell_price_pence !== null, 422, 'That product isn’t for sale on the till.');
        $i = $c->items()->create([
            'stock_item_id' => $p->id, 'name' => $p->name, 'qty' => max(1, min(99, $qty)), 'unit_pence' => (int) $p->sell_price_pence, 'vat_rate' => (float) $p->sell_vat,
            'course' => in_array($p->category, ['beer', 'wine', 'spirits', 'soft', 'hot'], true) ? 9 : 2, 'status' => 'sent', 'sent_at' => now(), 'added_by' => $by->id,
        ]);
        app(Inventory::class)->checkItemsSold($c, [$i], $by->name);
        return $i;
    }

    /**
     * A spa treatment on the bill. With an appointment, it's that booking being paid for
     * (and the booking is marked paid when the bill is). Without, it's a treatment sold
     * over the counter, e.g. a walk-in or one bought as a present.
     */
    public function addSpa(Check $c, PosStaff $by, ?\App\Models\SpaService $s, ?\App\Models\SpaAppointment $a = null): CheckItem
    {
        $this->mustBeOpen($c);
        abort_unless($c->restaurant->allows('leisure'), 403);
        $vat = (float) max(array_map('floatval', array_keys(\App\Support\Region::of($c->restaurant)['rates']))); // treatments are standard rated
        if ($a) {
            abort_unless($a->restaurant_id === $c->restaurant_id, 404);
            if ($a->paid || ! in_array($a->status, \App\Models\SpaAppointment::LIVE, true)) {
                throw ValidationException::withMessages(['spa' => 'That treatment is already paid for or was cancelled.']);
            }
            $on = CheckItem::where('spa_appointment_id', $a->id)->where('status', '!=', 'void')->whereHas('check', fn ($q) => $q->where('status', 'open'))->with('check')->first();
            if ($on) {
                throw ValidationException::withMessages(['spa' => 'That treatment is already on ' . ($on->check_id === $c->id ? 'this bill' : 'bill ' . $on->check->label()) . '.']);
            }
            $a->loadMissing('service');
            $this->spaCharged($c, $by, $a->service, $a->name);
            return $c->items()->create([
                'spa_service_id' => $a->spa_service_id, 'spa_appointment_id' => $a->id, 'name' => $a->service?->name ?? 'Treatment', 'qty' => 1,
                'unit_pence' => (int) $a->price_pence, 'vat_rate' => $vat, 'course' => 2, 'notes' => $a->name . ' · ' . $a->starts_at->format('H:i'),
                'status' => 'sent', 'sent_at' => now(), 'added_by' => $by->id,
            ]);
        }
        abort_unless($s && $s->restaurant_id === $c->restaurant_id && $s->active && $s->on_till, 422, 'That treatment isn’t for sale on the till.');
        // Sold over the counter: no booking to complete, so its products come out of stock now.
        if ($c->restaurant->allows('stock')) {
            app(Inventory::class)->spaUsed($s, $c->restaurant_id, 'Bill #' . $c->number, -1, $by->name);
        }
        $this->spaCharged($c, $by, $s, null);
        return $c->items()->create([
            'spa_service_id' => $s->id, 'name' => $s->name, 'qty' => 1, 'unit_pence' => (int) $s->price_pence, 'vat_rate' => $vat,
            'course' => 2, 'status' => 'sent', 'sent_at' => now(), 'added_by' => $by->id,
        ]);
    }

    /** Products a treatment charges the guest for go on the bill as their own lines (stock is taken with the treatment). */
    private function spaCharged(Check $c, PosStaff $by, ?\App\Models\SpaService $s, ?string $who): void
    {
        if (! $s) {
            return;
        }
        foreach ($s->products()->with('stock')->where('charge', true)->get() as $p) {
            if ($p->price_pence <= 0 || ! $p->stock) {
                continue;
            }
            $c->items()->create(['spa_service_id' => $s->id, 'name' => $p->stock->name, 'qty' => 1, 'unit_pence' => (int) $p->price_pence, 'vat_rate' => (float) $p->stock->sell_vat,
                'course' => 2, 'notes' => 'Used in ' . $s->name . ($who ? ' · ' . $who : ''), 'status' => 'sent', 'sent_at' => now(), 'added_by' => $by->id]);
        }
    }

    /** A one-off item not on the menu, e.g. "Corkage". Managers only, or with a manager's PIN. */
    public function addCustom(Check $c, PosStaff $by, string $name, int $pence, float $vat, ?string $pin): CheckItem
    {
        $this->mustBeOpen($c);
        $ok = $this->approver($c->restaurant, $by, $pin);
        $i = $c->items()->create(['name' => mb_substr($name, 0, 120), 'qty' => 1, 'unit_pence' => max(0, min(1000000, $pence)), 'vat_rate' => array_key_exists(\App\Support\Region::rateKey($vat), \App\Support\Region::of($c->restaurant)['rates']) ? $vat : (float) \App\Support\Region::of($c->restaurant)['rate'], 'course' => 2, 'status' => 'sent', 'sent_at' => now(), 'added_by' => $by->id]);
        $this->audit($c->restaurant, $by, 'custom_item', $c, ['name' => $i->name, 'pence' => $i->unit_pence], $ok);
        return $i;
    }

    /**
     * Send held items to the kitchen and bar: one ticket per course and station.
     * With $course, only that course is sent (e.g. "away mains").
     */
    public function send(Check $c, PosStaff $by, ?int $course = null): int
    {
        $this->mustBeOpen($c);
        $held = $c->items()->where('status', 'held')->when($course, fn ($q) => $q->where('course', $course))->get();
        if ($held->isEmpty()) {
            return 0;
        }
        $label = $c->label();
        foreach ($held->groupBy(fn ($i) => $i->course === 9 ? 'bar-9' : 'kitchen-' . $i->course) as $key => $group) {
            [$station, $courseNo] = explode('-', $key);
            $t = new Ticket([
                'check_id' => $c->id, 'label' => $label . ' · ' . (CheckItem::COURSES[(int) $courseNo] ?? 'Food') . ($c->covers ? ' · ' . $c->covers . ' covers' : ''),
                'course' => (int) $courseNo, 'station' => $station,
                'lines' => $group->map(fn ($i) => ['qty' => $i->qty, 'name' => $i->name, 'options' => $i->options, 'notes' => $i->notes, 'seat' => $i->seat])->values()->all(),
            ]);
            $t->restaurant_id = $c->restaurant_id;
            $t->save();
            CheckItem::whereIn('id', $group->pluck('id'))->update(['status' => 'sent', 'sent_at' => now(), 'ticket_id' => $t->id]);
        }
        app(Inventory::class)->checkItemsSold($c, $held, $by->name);
        $this->audit($c->restaurant, $by, 'send', $c, ['items' => $held->count(), 'course' => $course]);
        return $held->count();
    }

    /** One more of a line: held lines just count up; for lines already sent or poured, a new line goes on. */
    public function more(CheckItem $i, PosStaff $by, int $n = 1): CheckItem
    {
        $c = $i->check;
        $this->mustBeOpen($c);
        if ($i->status === 'void') {
            throw ValidationException::withMessages(['qty' => 'That line was taken off the bill.']);
        }
        if ($i->status === 'held') {
            $i->update(['qty' => min(99, $i->qty + $n)]);
            return $i;
        }
        $bar = $i->course === 9 || ! $i->menu_item_id; // drinks, products and other items go straight on
        $new = $i->replicate(['ticket_id']);
        $new->fill(['qty' => $n, 'status' => $bar ? 'sent' : 'held', 'sent_at' => $bar ? now() : null, 'void_reason' => null, 'added_by' => $by->id]);
        $new->save();
        if ($bar) {
            app(Inventory::class)->checkItemsSold($c, [$new], $by->name);
        }
        $this->audit($c->restaurant, $by, 'more', $c, ['item' => $i->name, 'qty' => $n]);
        return $new;
    }

    /**
     * One fewer of a line. Not yet sent: just counts down. Sent: needs a reason and a manager, except a drink
     * the same person rang up in the last five minutes, which is put right as a mistake (stock goes back).
     */
    public function less(CheckItem $i, PosStaff $by, ?string $reason, ?string $pin): void
    {
        $c = $i->check;
        $this->mustBeOpen($c);
        if ($i->status === 'void') {
            return;
        }
        if ($i->status === 'held') {
            $i->qty > 1 ? $i->update(['qty' => $i->qty - 1]) : $i->delete();
            return;
        }
        $mistake = $i->course === 9 && $i->added_by === $by->id && $i->created_at && $i->created_at->gt(now()->subMinutes(5));
        $ok = null;
        if (! $mistake) {
            if (! $reason) {
                throw ValidationException::withMessages(['reason' => 'Say why it’s being taken off (e.g. sent back, wrong order).']);
            }
            $ok = $this->approver($c->restaurant, $by, $pin);
        }
        $why = $mistake ? 'Rung up by mistake' : mb_substr($reason, 0, 120);
        DB::transaction(function () use ($i, $why, &$gone) {
            if ($i->qty > 1) {
                $gone = $i->replicate();
                $gone->fill(['qty' => 1, 'status' => 'void', 'void_reason' => $why]);
                $gone->save();
                $i->update(['qty' => $i->qty - 1]);
            } else {
                $i->update(['status' => 'void', 'void_reason' => $why]);
                $gone = $i;
            }
        });
        if ($mistake || $why === 'Not wanted') {
            app(Inventory::class)->checkItemReturned($gone, $by->name); // nothing was poured or made
        }
        if ($i->ticket_id) {
            $t = new Ticket(['check_id' => $c->id, 'label' => 'VOID · ' . $c->label(), 'course' => $i->course, 'station' => $i->course === 9 ? 'bar' : 'kitchen', 'lines' => [['qty' => 1, 'name' => 'NO ' . $i->name, 'options' => $i->options, 'notes' => $why, 'seat' => $i->seat]]]);
            $t->restaurant_id = $c->restaurant_id;
            $t->save();
        }
        $this->audit($c->restaurant, $by, 'void', $c, ['item' => $i->name, 'qty' => 1, 'pence' => $i->unit_pence, 'reason' => $why], $ok);
    }

    /** Remove an item. Held items go freely; sent items need a reason, and a manager if a staff member does it. */
    public function void(CheckItem $i, PosStaff $by, ?string $reason, ?string $pin): void
    {
        $c = $i->check;
        $this->mustBeOpen($c);
        if ($i->status === 'held') {
            $i->delete();
            return;
        }
        if ($i->status === 'void') {
            return;
        }
        if (! $reason) {
            throw ValidationException::withMessages(['reason' => 'Say why it’s being taken off (e.g. sent back, wrong order).']);
        }
        $ok = $this->approver($c->restaurant, $by, $pin);
        $i->update(['status' => 'void', 'void_reason' => mb_substr($reason, 0, 120)]);
        if ($reason === 'Not wanted') {
            app(Inventory::class)->checkItemReturned($i, $by->name); // nothing was made or poured
        }
        if ($i->ticket_id) {
            // Tell the kitchen too.
            $t = new Ticket(['check_id' => $c->id, 'label' => 'VOID · ' . $c->label(), 'course' => $i->course, 'station' => $i->course === 9 ? 'bar' : 'kitchen', 'lines' => [['qty' => $i->qty, 'name' => 'NO ' . $i->name, 'options' => null, 'notes' => $reason, 'seat' => $i->seat]]]);
            $t->restaurant_id = $c->restaurant_id;
            $t->save();
        }
        $this->audit($c->restaurant, $by, 'void', $c, ['item' => $i->name, 'qty' => $i->qty, 'pence' => $i->qty * $i->unit_pence, 'reason' => $reason], $ok);
    }

    /** Discount as a percentage or an amount. Needs a manager unless the restaurant lets staff give them. */
    public function discount(Check $c, PosStaff $by, ?int $percent, ?int $pence, ?string $note, ?string $pin): void
    {
        $this->mustBeOpen($c);
        $c->load('items');
        $amount = $percent !== null ? (int) round($c->subtotal() * max(0, min(100, $percent)) / 100) : max(0, (int) $pence);
        $amount = min($amount, $c->subtotal());
        $ok = $by->isManager() || $c->restaurant->setting('pos_staff_discount') || $amount === 0 ? $by : $this->approver($c->restaurant, $by, $pin);
        $c->update(['discount_pence' => $amount, 'discount_note' => $note ? mb_substr($note, 0, 120) : ($percent !== null ? $percent . '% off' : null), 'loyalty_redeem' => null]);
        $this->audit($c->restaurant, $by, 'discount', $c, ['pence' => $amount, 'percent' => $percent, 'note' => $note], $ok === $by ? null : $ok);
    }

    public function service(Check $c, PosStaff $by, float $percent): void
    {
        $this->mustBeOpen($c);
        $c->update(['service_percent' => round(max(0, min(25, $percent)), 2)]);
        $this->audit($c->restaurant, $by, 'service', $c, ['percent' => $c->service_percent]);
    }

    public function move(Check $c, PosStaff $by, ?Table $to): void
    {
        $this->mustBeOpen($c);
        if ($to && $c->restaurant->checks()->where('table_id', $to->id)->where('status', 'open')->where('id', '!=', $c->id)->exists()) {
            throw ValidationException::withMessages(['table' => $to->name . ' already has an open bill.']);
        }
        $from = $c->table?->name;
        $c->update(['table_id' => $to?->id]);
        $this->audit($c->restaurant, $by, 'move', $c, ['from' => $from, 'to' => $to?->name]);
    }

    /**
     * Adds everything on one bill to another (e.g. a sale rung up at the counter going onto a table's
     * bill, or onto a bar tab). The first bill is then closed. Not for bills with payments on them.
     */
    public function merge(Check $from, Check $into, PosStaff $by): Check
    {
        $this->mustBeOpen($from);
        $this->mustBeOpen($into);
        abort_unless($from->restaurant_id === $into->restaurant_id && $from->id !== $into->id, 422);
        $from->load('items', 'payments');
        if ($from->paid() > 0) {
            throw ValidationException::withMessages(['check' => 'This bill has a payment on it, so it can’t be added to another.']);
        }
        DB::transaction(function () use ($from, $into, $by) {
            CheckItem::where('check_id', $from->id)->update(['check_id' => $into->id]);
            \App\Models\Ticket::where('check_id', $from->id)->update(['check_id' => $into->id]);
            if ($from->covers > $into->covers) {
                $into->update(['covers' => $from->covers]);
            }
            if ($from->loyalty_card_id && ! $into->loyalty_card_id) {
                $into->update(['loyalty_card_id' => $from->loyalty_card_id]);
            }
            $from->update(['status' => 'void', 'closed_at' => now(), 'closed_by' => $by->id]);
            $this->audit($from->restaurant, $by, 'merge', $into, ['from' => $from->number, 'items' => $from->items->count()]);
        });
        return $into->fresh();
    }

    /**
     * Split a bill by item: the chosen items (some or all of a line) move to a new bill of their own, for one
     * person to pay now. The rest stays on this bill. $qtys is item id => how many.
     */
    public function splitOff(Check $from, array $qtys, PosStaff $by): Check
    {
        $this->mustBeOpen($from);
        $from->load('items', 'payments', 'table');
        $pick = [];
        foreach ($qtys as $id => $q) {
            $q = (int) $q;
            if ($q <= 0) { continue; }
            $i = $from->items->firstWhere('id', (int) $id);
            if (! $i || $i->status === 'void' || $q > $i->qty) {
                throw ValidationException::withMessages(['items' => 'Those items aren’t on this bill any more. Try again.']);
            }
            $pick[$i->id] = [$i, $q];
        }
        if (! $pick) {
            throw ValidationException::withMessages(['items' => 'Choose at least one item.']);
        }
        $live = $from->items->where('status', '!=', 'void');
        if (count($pick) === $live->count() && collect($pick)->every(fn ($x) => $x[1] === $x[0]->qty)) {
            throw ValidationException::withMessages(['items' => 'That’s everything on the bill. Just take the payment instead.']);
        }
        $moving = collect($pick)->sum(fn ($x) => $x[1] * $x[0]->unit_pence);
        if ($from->paid() > 0 && $from->subtotal() - $moving < $from->paid()) {
            throw ValidationException::withMessages(['items' => 'Part of this bill is already paid, so not all of that can come off it.']);
        }
        return DB::transaction(function () use ($from, $pick, $by) {
            $name = trim(($from->table?->name ?? $from->name ?? ('Bill ' . $from->number)) . ' · split');
            $new = $this->open($from->restaurant, $by, null, 1, mb_substr($name, 0, 60));
            $new->update(['service_percent' => $from->service_percent, 'booking_id' => $from->booking_id]);
            foreach ($pick as [$i, $q]) {
                if ($q === $i->qty) {
                    $i->update(['check_id' => $new->id]);
                } else {
                    $i->update(['qty' => $i->qty - $q]);
                    $copy = $i->replicate();
                    $copy->check_id = $new->id;
                    $copy->qty = $q;
                    $copy->save();
                }
            }
            $this->audit($from->restaurant, $by, 'split', $from, ['to' => $new->number, 'items' => array_sum(array_map(fn ($x) => $x[1], $pick))]);
            return $new->fresh();
        });
    }

    /** Close a bill with nothing on it, or void a whole bill (manager). */
    public function voidCheck(Check $c, PosStaff $by, ?string $reason, ?string $pin): void
    {
        $this->mustBeOpen($c);
        $c->load('items', 'payments');
        if ($c->paid() > 0) {
            throw ValidationException::withMessages(['check' => 'This bill has payments on it. Refund them first.']);
        }
        $hasSent = $c->items->where('status', 'sent')->isNotEmpty();
        $ok = $hasSent ? $this->approver($c->restaurant, $by, $pin) : null;
        if ($hasSent && ! $reason) {
            throw ValidationException::withMessages(['reason' => 'Say why the bill is being cancelled.']);
        }
        $c->update(['status' => 'void', 'closed_at' => now(), 'closed_by' => $by->id]);
        $this->audit($c->restaurant, $by, 'void_check', $c, ['pence' => $c->subtotal(), 'reason' => $reason], $ok);
    }

    /**
     * Take a payment towards a bill: cash, card on the card machine, or by the guest's phone (stripe).
     * Any tip is kept separately from the bill. The bill closes when nothing is left to pay.
     */
    public function pay(Check $c, ?PosStaff $by, string $method, int $amount, int $tip, ?int $tendered = null, ?string $pi = null): \App\Models\CheckPayment
    {
        $this->mustBeOpen($c);
        $c->loadMissing('items', 'payments');
        $amount = max(0, min($amount, $c->due()));
        if ($amount === 0 && $tip === 0) {
            throw ValidationException::withMessages(['amount' => 'Nothing to pay on this bill.']);
        }
        $p = $c->payments()->create(['method' => $method, 'amount_pence' => $amount, 'tip_pence' => max(0, $tip), 'tendered_pence' => $tendered,
            'status' => 'done', 'stripe_pi' => $pi, 'staff_id' => $by?->id, 'till_id' => $this->onTill?->id]);
        $c->unsetRelation('payments');
        if ($c->due() <= 0) {
            // A bill belongs to the till that closed it, for cashing up.
            $c->update(['status' => 'paid', 'closed_by' => $by?->id, 'closed_at' => now(), 'till_id' => $this->onTill?->id ?? $c->till_id]);
            // Spa bookings paid for on this bill now show as paid in the calendar.
            $appts = $c->items->where('status', '!=', 'void')->pluck('spa_appointment_id')->filter();
            if ($appts->isNotEmpty()) {
                \App\Models\SpaAppointment::whereIn('id', $appts)->update(['paid' => true]);
            }
            // Loyalty: any reward comes off the card, and the bill earns stamps or points. Never stops a payment.
            try {
                app(Loyalty::class)->checkPaid($c, $by);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $this->audit($c->restaurant, $by, 'pay', $c, ['method' => $method, 'amount' => $amount, 'tip' => $tip]);
        return $p;
    }

    private function mustBeOpen(Check $c): void
    {
        if ($c->status !== 'open') {
            throw ValidationException::withMessages(['check' => 'This bill is already closed.']);
        }
    }
}
