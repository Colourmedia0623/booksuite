<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['options' => 'array', 'ship_to' => 'array', 'dispatch_on' => 'date'];
    }

    public function order() { return $this->belongsTo(Order::class); }
    public function menuItem() { return $this->belongsTo(MenuItem::class); }
    public function lineTotal(): int { return $this->unit_pence * $this->qty; }

    /** Where it's going, on one line: "Jo Bloggs, 1 High St, Kendal, LA9 4AB" (only for orders sent to several addresses). */
    /**
     * What the customer sees under this line on the pay page and their order page: the gift message, when it goes
     * (or when to collect it) and where to. [[label, value], ...]
     */
    public function details(Order $o): array
    {
        $out = [];
        if ($this->notes) { $out[] = [$this->menuItem?->soldAsGift() ? 'Message' : 'Note', '“' . $this->notes . '”']; }
        $day = $this->dispatch_on ?? $o->dispatch_on;
        if ($o->type === 'post') {
            if ($day) { $out[] = ['Dispatch on', $day->format('D j M')]; }
            $to = $this->shipLine() ?: implode(', ', array_filter([$o->name, $o->address, $o->town, $o->postcode]));
            if ($to) { $out[] = ['To', $to]; }
        } elseif ($o->type === 'delivery') {
            if ($o->collect_at) { $out[] = ['Deliver on', $o->collect_at->format('D j M, g:ia')]; }
            $to = $this->shipLine() ?: implode(', ', array_filter([$o->name, $o->address, $o->town, $o->postcode]));
            if ($to) { $out[] = ['To', $to]; }
        } elseif ($o->type === 'collection' && $o->collect_at) {
            $out[] = ['Collect on', $o->collect_at->format('D j M, g:ia')];
        }
        return $out;
    }

    public function shipLine(): ?string
    {
        $s = (array) ($this->ship_to ?? []);
        return $s ? implode(', ', array_filter([$s['name'] ?? '', $s['address'] ?? '', $s['town'] ?? '', $s['county'] ?? '', $s['postcode'] ?? ''])) . (! empty($s['service']) ? ' · ' . $s['service'] : '') : null;
    }
}
