<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A sub-order: the items going together in one parcel, to one address, with one gift message. */
class OrderParcel extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ship_to' => 'array', 'item_ids' => 'array', 'packed_at' => 'datetime', 'dispatched_at' => 'datetime', 'dispatch_on' => 'date'];
    }

    public function order() { return $this->belongsTo(Order::class); }

    /** "70-2". */
    public function number(): string { return $this->order->number . '-' . $this->seq; }

    public function items() { return $this->order->items->whereIn('id', array_map('intval', (array) $this->item_ids))->values(); }

    public function addressLine(): string
    {
        $s = (array) ($this->ship_to ?? []);
        return implode(', ', array_filter([$s['name'] ?? '', $s['address'] ?? '', $s['town'] ?? '', $s['county'] ?? '', $s['postcode'] ?? '']));
    }

    /**
     * Split an order into sub-orders: one per address, and one for each item carrying its own gift message.
     * Only for orders that go somewhere (post or delivery) and only when there's more than one parcel.
     */
    public static function split(Order $o): void
    {
        if (! in_array($o->type, ['post', 'delivery'], true) || $o->parcels()->exists()) { return; }
        $o->loadMissing('items');
        $groups = [];
        foreach ($o->items as $i) {
            $to = (array) ($i->ship_to ?: ['name' => $o->name, 'address' => $o->address, 'town' => $o->town, 'postcode' => $o->postcode]);
            $key = strtolower(preg_replace('/\s+/', '', ($to['address'] ?? '') . '|' . ($to['postcode'] ?? '') . '|' . ($to['name'] ?? '')));
            if (trim((string) $i->notes) !== '') { $key .= '|msg' . $i->id; }
            $key .= '|on' . ($i->dispatch_on?->format('Y-m-d') ?? '');
            $groups[$key] ??= ['ship_to' => $to, 'message' => trim((string) $i->notes) ?: null, 'items' => [], 'service' => $to['service'] ?? null, 'on' => $i->dispatch_on?->format('Y-m-d')];
            $groups[$key]['items'][] = $i->id;
        }
        if (count($groups) < 2) { return; }
        $seq = 0;
        foreach ($groups as $g) {
            $o->parcels()->create(['seq' => ++$seq, 'ship_to' => $g['ship_to'], 'message' => $g['message'], 'item_ids' => $g['items'], 'service' => $g['service'], 'dispatch_on' => $g['on']]);
        }
    }
}
