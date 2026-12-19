<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One entry in a customer's address book. */
class GuestAddress extends Model
{
    protected $guarded = ['id', 'guest_id'];

    protected function casts(): array { return ['is_default' => 'boolean']; }

    public function guest() { return $this->belongsTo(Guest::class); }

    /** For pickers: "Mum · Jo Smith, 22 Mill Lane, Leeds, LS1 4AP". */
    public function line(): string
    {
        return ($this->label ? $this->label . ' · ' : '') . implode(', ', array_filter([$this->name, $this->address, $this->town, $this->postcode]));
    }

    /** What the checkout needs to fill an address in. */
    public function forCheckout(): array
    {
        return ['id' => $this->id, 'label' => $this->line(), 'name' => $this->name, 'address' => $this->address, 'town' => $this->town, 'postcode' => $this->postcode, 'phone' => (string) $this->phone];
    }

    /** The same place: same street and postcode, ignoring case and spaces. */
    public static function key(string $address, string $postcode): string
    {
        return strtolower(preg_replace('/\s+/', '', $address . '|' . $postcode));
    }
}
