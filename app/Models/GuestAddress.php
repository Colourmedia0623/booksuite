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
        return ($this->label ? $this->label . ' · ' : '') . implode(', ', array_filter([$this->name, $this->address, $this->town, $this->county, $this->postcode]));
    }

    /** House number and street on one line ("22 Mill Lane"), a house name with a comma ("Rose Cottage, Mill Lane"). */
    public static function street(?string $line1, ?string $line2): string
    {
        $line1 = trim((string) $line1); $line2 = trim((string) $line2);
        if ($line1 === '' || $line2 === '') { return $line1 . $line2; }
        return preg_match('/^\d+[a-z]?$/i', $line1) ? $line1 . ' ' . $line2 : $line1 . ', ' . $line2;
    }

    /** What the checkout needs to fill an address in: the parts, guessed from older addresses saved as one line. */
    public function forCheckout(): array
    {
        $first = $this->first_name; $last = $this->last_name; $l1 = $this->line1; $l2 = $this->line2;
        if ($first === null && $last === null) { $bits = preg_split('/\s+/', trim((string) $this->name), 2); $first = $bits[0] ?? ''; $last = $bits[1] ?? ''; }
        if ($l1 === null && $l2 === null) {
            if (preg_match('/^(\d+[a-z]?)\s+(.+)$/i', (string) $this->address, $m)) { $l1 = $m[1]; $l2 = $m[2]; }
            else { $bits = array_map('trim', explode(',', (string) $this->address, 2)); $l1 = $bits[0] ?? ''; $l2 = $bits[1] ?? ''; }
        }
        return ['id' => $this->id, 'label' => $this->line(), 'first' => (string) $first, 'last' => (string) $last, 'line1' => (string) $l1, 'line2' => (string) $l2,
            'name' => $this->name, 'address' => $this->address, 'town' => $this->town, 'county' => (string) $this->county, 'postcode' => $this->postcode, 'phone' => (string) $this->phone];
    }

    /** The same place: same street and postcode, ignoring case and spaces. */
    public static function key(string $address, string $postcode): string
    {
        return strtolower(preg_replace('/\s+/', '', $address . '|' . $postcode));
    }
}
