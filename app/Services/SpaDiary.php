<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\SpaAppointment;
use App\Models\SpaResource;
use App\Models\SpaService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The spa diary: who's free when, and booking treatments. A therapist and a treatment room are each busy from the
 * start of a treatment until its clean-down is over. A facility (sauna, pool) takes as many people as its capacity.
 */
class SpaDiary
{
    /** Opening hours of the spa calendar, e.g. ['08:00', '20:00']. */
    public function hours(Restaurant $r): array
    {
        return [$r->setting('spa_open') ?: '08:00', $r->setting('spa_close') ?: '20:00'];
    }

    /** Is this therapist, room or facility free from $from until $until? */
    public function free(SpaResource $res, CarbonImmutable $from, CarbonImmutable $until, ?int $ignore = null): bool
    {
        $col = $res->kind === 'staff' ? 'staff_id' : 'room_id';
        $busy = SpaAppointment::where($col, $res->id)->whereIn('status', ['booked', 'arrived'])
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore))
            ->where('starts_at', '<', $until)->where('clear_at', '>', $from)->count();
        return $busy < ($res->kind === 'facility' ? max(1, $res->capacity) : 1);
    }

    /**
     * Books (or moves, when $a is given) a treatment. $d: start (Y-m-d H:i), staff_id, room_id (optional: the first free
     * room that does this treatment is used), name, email, phone, notes, medical, stay_id, to_room, paid, price.
     */
    public function book(Restaurant $r, SpaService $s, array $d, ?SpaAppointment $a = null, string $source = 'staff'): SpaAppointment
    {
        abort_unless($s->restaurant_id === $r->id, 404);
        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $d['start'], 'UTC');
        $end = $start->addMinutes($s->duration_min);
        $clear = $end->addMinutes($s->buffer_min);
        [$open, $close] = $this->hours($r);
        if ($start->format('H:i') < $open || $end->format('H:i') > $close || $end->format('Y-m-d') !== $start->format('Y-m-d')) {
            throw ValidationException::withMessages(['start' => 'That’s outside spa hours (' . $open . ' to ' . $close . ').']);
        }
        $allowed = $s->resources()->where('active', true)->get();
        return DB::transaction(function () use ($r, $s, $d, $a, $source, $start, $end, $clear, $allowed) {
            $staff = null;
            $room = null;
            if (in_array($s->needs, ['staff_room', 'staff'], true)) {
                $staff = $allowed->where('kind', 'staff')->firstWhere('id', (int) ($d['staff_id'] ?? 0));
                if (! $staff) {
                    throw ValidationException::withMessages(['staff_id' => 'Choose a therapist who does ' . $s->name . '.']);
                }
                SpaResource::whereKey($staff->id)->lockForUpdate()->first();
                if (! $this->free($staff, $start, $clear, $a?->id)) {
                    throw ValidationException::withMessages(['staff_id' => $staff->name . ' is busy then.']);
                }
            }
            if (in_array($s->needs, ['staff_room', 'facility'], true)) {
                $kind = $s->needs === 'facility' ? 'facility' : 'room';
                $rooms = $allowed->where('kind', $kind)->sortBy('sort');
                if (! empty($d['room_id'])) {
                    $rooms = $rooms->where('id', (int) $d['room_id']);
                }
                $room = $rooms->first(fn ($x) => $this->free($x, $start, $clear, $a?->id));
                if (! $room) {
                    throw ValidationException::withMessages(['room_id' => ($kind === 'facility' ? 'The facility' : 'No treatment room for ' . $s->name) . ' is free then.']);
                }
            }
            $fields = [
                'spa_service_id' => $s->id, 'staff_id' => $staff?->id, 'room_id' => $room?->id,
                'starts_at' => $start, 'ends_at' => $end, 'clear_at' => $clear,
            ];
            if ($a) {
                $a->update($fields + array_filter(array_intersect_key($d, array_flip(['name', 'email', 'phone', 'notes', 'medical'])), fn ($v) => $v !== null));
                return $a;
            }
            $stay = ! empty($d['stay_id']) ? $r->stays()->find((int) $d['stay_id']) : null;
            return $r->spaAppointments()->create($fields + [
                'ref' => strtoupper(Str::random(6)), 'token' => Str::random(40), 'order_ref' => $d['order_ref'] ?? null,
                'name' => $d['name'] ?? ($stay?->name ?? 'Guest'), 'email' => $d['email'] ?? $stay?->email, 'phone' => $d['phone'] ?? $stay?->phone,
                'guest_id' => $stay?->guest_id, 'stay_id' => $stay?->id, 'to_room' => (bool) ($d['to_room'] ?? false) && $stay,
                'price_pence' => isset($d['price']) && $d['price'] !== '' ? (int) round($d['price'] * 100) : $s->price_pence,
                'paid' => (bool) ($d['paid'] ?? false), 'notes' => $d['notes'] ?? null, 'medical' => $d['medical'] ?? null, 'source' => $source,
            ]);
        });
    }

    /** Marks a treatment arrived / completed / cancelled / no-show. Completed ones marked "to room" go on the stay's bill. */
    public function status(SpaAppointment $a, string $status): void
    {
        $a->update(['status' => $status]);
        // The products the treatment used come out of stock when it's done (and go back if that's undone).
        if ($a->restaurant->allows('stock')) {
            if ($status === 'completed' && ! $a->stock_taken) {
                app(Inventory::class)->spaUsed($a->service, $a->restaurant_id, 'Spa ' . $a->ref);
                $a->update(['stock_taken' => true]);
            } elseif ($status !== 'completed' && $a->stock_taken) {
                app(Inventory::class)->spaUsed($a->service, $a->restaurant_id, 'Spa ' . $a->ref . ' undone', 1);
                $a->update(['stock_taken' => false]);
            }
        }
        if ($status === 'completed' && $a->to_room && $a->stay && ! $a->paid) {
            $when = ' (spa, ' . $a->starts_at->format('j M H:i') . ')';
            $a->stay->charges()->create(['kind' => 'charge', 'description' => $a->service->name . $when, 'amount_pence' => $a->price_pence, 'method' => null]);
            foreach ($a->service->products()->with('stock')->where('charge', true)->get() as $p) {
                $a->stay->charges()->create(['kind' => 'charge', 'description' => ($p->stock?->name ?? 'Product') . $when, 'amount_pence' => $p->price_pence, 'method' => null]);
            }
            $a->update(['paid' => true]);
        }
    }

    /** Free start times for a treatment on a day (every 15 minutes), with the therapists free at each. */
    public function slots(Restaurant $r, SpaService $s, string $date): array
    {
        [$open, $close] = $this->hours($r);
        $out = [];
        $staff = $s->resources()->where('active', true)->where('kind', 'staff')->get();
        $rooms = $s->resources()->where('active', true)->whereIn('kind', ['room', 'facility'])->get();
        $t = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $open, 'UTC');
        $last = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $close, 'UTC')->subMinutes($s->duration_min);
        $now = $r->wallNow();
        for (; $t->lte($last); $t = $t->addMinutes(15)) {
            if ($t->lt($now)) {
                continue;
            }
            $clear = $t->addMinutes($s->duration_min + $s->buffer_min);
            $who = $s->needs === 'facility' ? collect([null]) : $staff->filter(fn ($x) => $this->free($x, $t, $clear));
            $roomOk = $s->needs === 'staff' || $rooms->contains(fn ($x) => $this->free($x, $t, $clear));
            if ($who->count() && $roomOk) {
                $out[] = ['time' => $t->format('H:i'), 'staff' => $who->filter()->map(fn ($x) => ['id' => $x->id, 'name' => $x->name])->values()->all()];
            }
        }
        return $out;
    }
}
