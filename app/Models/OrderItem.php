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
    public function shipLine(): ?string
    {
        $s = (array) ($this->ship_to ?? []);
        return $s ? implode(', ', array_filter([$s['name'] ?? '', $s['address'] ?? '', $s['town'] ?? '', $s['county'] ?? '', $s['postcode'] ?? ''])) . (! empty($s['service']) ? ' · ' . $s['service'] : '') : null;
    }
}
