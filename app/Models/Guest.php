<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guest extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const TAGS = ['VIP', 'Regular', 'Vegan', 'Vegetarian', 'Allergy', 'Wheelchair', 'High chair', 'Birthday', 'Anniversary', 'Press', 'Staff'];

    protected function casts(): array
    {
        return ['tags' => 'array', 'last_visit_at' => 'datetime', 'marketing_opt_in' => 'boolean', 'birthday' => 'date', 'anniversary' => 'date'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function bookings() { return $this->hasMany(Booking::class)->orderByDesc('starts_at'); }
    public function stays() { return $this->hasMany(Stay::class)->orderByDesc('arrival'); }

    /** Finds the guest by email or phone at this restaurant, or creates one. */
    public static function match(Restaurant $r, string $name, ?string $email, ?string $phone): self
    {
        $digits = $phone ? preg_replace('/\D/', '', $phone) : '';
        $q = static::where('restaurant_id', $r->id);
        $g = null;
        if ($email) {
            $g = (clone $q)->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
        }
        if (! $g && strlen($digits) >= 9) {
            $g = (clone $q)->whereNotNull('phone')->get()->first(fn ($x) => substr(preg_replace('/\D/', '', $x->phone), -9) === substr($digits, -9));
        }
        if (! $g) {
            $g = new static(['name' => $name, 'email' => $email ?: null, 'phone' => $phone ?: null]);
            $g->restaurant_id = $r->id;
            $g->save();
        } else {
            $g->fill(array_filter(['email' => $g->email ?: $email, 'phone' => $g->phone ?: $phone]))->save();
        }
        return $g;
    }

    public function unsubscribeUrl(): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('public.unsubscribe', ['guest' => $this->id]);
    }
}
