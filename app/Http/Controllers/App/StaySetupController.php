<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\StayExtra;
use App\Models\StayRate;
use App\Models\StayType;
use App\Models\StayUnit;
use App\Services\StayCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Setting up rooms & stays: what's bookable, units, seasonal prices, extras, policies and calendar sync. */
class StaySetupController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.stays.setup', [
            'types' => $restaurant->stayTypes()->with(['units', 'rates'])->get(),
            'extras' => $restaurant->stayExtras()->get(),
        ]);
    }

    /** Extras: their own page, each one optionally drawing from a stock item the till also sells. */
    public function extras(Restaurant $restaurant, \App\Services\StayStock $stock)
    {
        return view('app.stays.extras', [
            'extras' => $restaurant->stayExtras()->with('stockItem')->get(),
            'stockItems' => $restaurant->stockItems()->where('active', true)->orderBy('name')->get(),
            'reserved' => $stock->reserved($restaurant),
        ]);
    }

    public function editType(Restaurant $restaurant, ?StayType $type = null)
    {
        $type ??= new StayType(['kind' => 'room', 'sleeps' => 2, 'included' => 2, 'min_nights' => 1, 'max_nights' => 28, 'breakfast' => 'none', 'active' => true]);
        abort_unless(! $type->exists || $type->restaurant_id === $restaurant->id, 404);
        return view('app.stays.type', ['t' => $type]);
    }

    public function saveType(Request $request, Restaurant $restaurant, ?StayType $type = null)
    {
        abort_unless(! $type || $type->restaurant_id === $restaurant->id, 404);
        $d = $request->validate([
            'name' => 'required|string|max:80', 'kind' => 'required|in:' . implode(',', array_keys(StayType::KINDS)),
            'description' => 'nullable|string|max:3000', 'sleeps' => 'required|integer|min:1|max:40', 'included' => 'required|integer|min:1|max:40',
            'extra_guest' => 'nullable|numeric|min:0|max:10000', 'price' => 'required|numeric|min:0|max:100000', 'weekend' => 'nullable|numeric|min:0|max:100000',
            'min_nights' => 'required|integer|min:1|max:60', 'max_nights' => 'required|integer|min:1|max:365',
            'arrival_days' => 'nullable|array', 'arrival_days.*' => 'integer|min:1|max:7',
            'breakfast' => 'required|in:none,included,extra', 'breakfast_price' => 'nullable|numeric|min:0|max:1000',
            'beds' => 'nullable|string|max:120', 'amenities' => 'nullable|array', 'amenities.*' => 'in:' . implode(',', array_keys(StayType::AMENITIES)),
            'photos' => 'nullable|array|max:8', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:6144', 'remove_photos' => 'nullable|array',
            'units' => 'nullable|integer|min:0|max:200',
        ]);
        $type ??= new StayType();
        $type->fill([
            'name' => $d['name'], 'kind' => $d['kind'], 'description' => $d['description'] ?? null, 'sleeps' => $d['sleeps'], 'included' => min($d['included'], $d['sleeps']),
            'extra_guest_pence' => (int) round(($d['extra_guest'] ?? 0) * 100), 'price_pence' => (int) round($d['price'] * 100),
            'weekend_pence' => isset($d['weekend']) && $d['weekend'] !== null ? (int) round($d['weekend'] * 100) : null,
            'min_nights' => $d['min_nights'], 'max_nights' => max($d['min_nights'], $d['max_nights']),
            'arrival_days' => ! empty($d['arrival_days']) && count($d['arrival_days']) < 7 ? array_values(array_map('intval', $d['arrival_days'])) : null,
            'breakfast' => $d['breakfast'], 'breakfast_pence' => (int) round(($d['breakfast_price'] ?? 0) * 100),
            'beds' => $d['beds'] ?? null, 'amenities' => $d['amenities'] ?? [], 'pets' => $request->boolean('pets'), 'choose_room' => $request->boolean('choose_room'), 'active' => $request->boolean('active', true),
        ]);
        $photos = array_values(array_diff((array) $type->photos, (array) ($d['remove_photos'] ?? [])));
        foreach ((array) $request->file('photos', []) as $f) {
            $photos[] = $f->storeAs('stays/' . $restaurant->id, Str::random(20) . '.' . $f->extension(), 'public');
        }
        foreach (array_diff((array) $type->photos, $photos) as $gone) {
            Storage::disk('public')->delete($gone);
        }
        $type->photos = array_slice($photos, 0, 8);
        $new = ! $type->exists;
        if ($new) {
            $type->restaurant_id = $restaurant->id;
            $type->sort = (int) $restaurant->stayTypes()->max('sort') + 1;
        }
        $type->save();
        // A new type: make its units at the same time ("Double room" × 4 → Double room 1 to 4).
        if ($new && ! empty($d['units'])) {
            for ($i = 1; $i <= $d['units']; $i++) {
                $this->makeUnit($restaurant, $type, $d['units'] === 1 ? $type->name : $type->name . ' ' . $i);
            }
        }
        return redirect()->route('app.stays.setup', $restaurant)->with('ok', $type->name . ' saved.');
    }

    public function deleteType(Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id, 404);
        if (\App\Models\Stay::where('stay_type_id', $type->id)->exists()) {
            $type->update(['active' => false]);
            return back()->with('ok', $type->name . ' has stays, so it’s been hidden instead of deleted.');
        }
        $type->delete();
        return back()->with('ok', 'Deleted.');
    }

    public function addUnit(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id, 404);
        $name = $request->validate(['name' => 'required|string|max:60'])['name'];
        $this->makeUnit($restaurant, $type, $name);
        return back()->with('ok', $name . ' added.');
    }

    public function saveUnit(Request $request, Restaurant $restaurant, StayUnit $unit, StayCalendar $cal)
    {
        abort_unless($unit->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:60', 'description' => 'nullable|string|max:2000', 'features' => 'nullable|string|max:2000',
            'sleeps' => 'nullable|integer|min:1|max:' . max(1, (int) $unit->type->sleeps), 'beds' => 'nullable|array', 'beds.*' => 'nullable|integer|min:0|max:12',
            'dogs' => 'nullable|in:type,yes,no',
            'photos' => 'nullable|array|max:6', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:6144', 'remove_photos' => 'nullable|array',
            'imports' => 'nullable|array|max:6', 'imports.*.name' => 'nullable|string|max:50', 'imports.*.url' => 'nullable|url|max:600']);
        $imports = collect($d['imports'] ?? [])->filter(fn ($x) => ! empty($x['url']) && preg_match('#^https://#i', $x['url']))->map(fn ($x) => ['name' => trim($x['name'] ?? ''), 'url' => trim($x['url'])])->values()->all();
        // This room's own photos (a view, a four-poster…), shown to guests alongside the room type's.
        $photos = array_values(array_diff((array) $unit->photos, (array) ($d['remove_photos'] ?? [])));
        foreach ((array) $request->file('photos', []) as $f) {
            $photos[] = $f->storeAs('stays/' . $restaurant->id, Str::random(20) . '.' . $f->extension(), 'public');
        }
        foreach (array_diff((array) $unit->photos, $photos) as $gone) {
            Storage::disk('public')->delete($gone);
        }
        $features = array_values(array_filter(array_map(fn ($x) => mb_substr(trim(ltrim(trim($x), '-•*')), 0, 100), preg_split('/\r?\n/', (string) ($d['features'] ?? '')))));
        $beds = array_filter(array_map('intval', array_intersect_key((array) ($d['beds'] ?? []), StayUnit::BEDS)));
        $unit->update(['name' => $d['name'], 'description' => trim((string) ($d['description'] ?? '')) ?: null, 'photos' => array_slice($photos, 0, 6),
            'features' => array_slice($features, 0, 15) ?: null, 'sleeps' => $d['sleeps'] ?? null, 'beds' => $beds ?: null,
            'family' => $request->boolean('family'), 'cot' => $request->boolean('cot'), 'dogs' => match ($d['dogs'] ?? 'type') { 'yes' => true, 'no' => false, default => null },
            'active' => $request->boolean('active', true), 'ical_imports' => $imports]);
        $problem = $imports ? $cal->import($unit->fresh()) : null;
        return back()->with('ok', $unit->name . ' saved.' . ($imports ? ($problem ? ' Calendar sync: ' . $problem : ' Calendars synced.') : ''));
    }

    public function syncUnit(Restaurant $restaurant, StayUnit $unit, StayCalendar $cal)
    {
        abort_unless($unit->restaurant_id === $restaurant->id, 404);
        $problem = $cal->import($unit);
        return back()->with('ok', $problem ? 'Synced, with a problem: ' . $problem : $unit->name . ' synced.');
    }

    public function deleteUnit(Restaurant $restaurant, StayUnit $unit)
    {
        abort_unless($unit->restaurant_id === $restaurant->id, 404);
        if ($unit->stays()->exists()) {
            $unit->update(['active' => false]);
            return back()->with('ok', $unit->name . ' has stays, so it’s been taken out of use instead of deleted.');
        }
        $unit->delete();
        return back()->with('ok', 'Deleted.');
    }

    public function addRate(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:60', 'date_from' => 'required|date', 'date_to' => 'required|date|after_or_equal:date_from',
            'price' => 'required|numeric|min:0|max:100000', 'weekend' => 'nullable|numeric|min:0|max:100000', 'week' => 'nullable|numeric|min:0|max:1000000', 'min_nights' => 'nullable|integer|min:1|max:60']);
        $type->rates()->create(['name' => $d['name'], 'date_from' => $d['date_from'], 'date_to' => $d['date_to'], 'price_pence' => (int) round($d['price'] * 100),
            'weekend_pence' => isset($d['weekend']) ? (int) round($d['weekend'] * 100) : null, 'week_pence' => isset($d['week']) ? (int) round($d['week'] * 100) : null, 'min_nights' => $d['min_nights'] ?? null]);
        return back()->with('ok', $d['name'] . ' prices added for ' . $type->name . '.');
    }

    public function deleteRate(Restaurant $restaurant, StayRate $rate)
    {
        abort_unless($rate->type && $rate->type->restaurant_id === $restaurant->id, 404);
        $rate->delete();
        return back()->with('ok', 'Season removed.');
    }

    public function saveExtra(Request $request, Restaurant $restaurant, ?StayExtra $extra = null)
    {
        abort_unless(! $extra || $extra->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:80', 'description' => 'nullable|string|max:200', 'price' => 'required|numeric|min:0|max:10000', 'per' => 'required|in:' . implode(',', array_keys(StayExtra::PER)),
            'ask' => 'nullable|string|max:80', 'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'stock_item_id' => 'nullable|integer', 'stock_qty' => 'nullable|numeric|min:0.001|max:10000']);
        $stockId = ! empty($d['stock_item_id']) ? $restaurant->stockItems()->whereKey($d['stock_item_id'])->value('id') : null;
        $extra ??= new StayExtra();
        $extra->fill(['name' => $d['name'], 'description' => $d['description'] ?? null, 'price_pence' => (int) round($d['price'] * 100), 'per' => $d['per'], 'active' => $request->boolean('active', true),
            'ask' => trim((string) ($d['ask'] ?? '')) ?: null, 'stock_item_id' => $stockId, 'stock_qty' => $stockId && ! empty($d['stock_qty']) ? (float) $d['stock_qty'] : null]);
        if (! $extra->exists) {
            $extra->restaurant_id = $restaurant->id;
        }
        if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
            if ($extra->photo) {
                Storage::disk('public')->delete($extra->photo);
            }
            $extra->photo = $request->hasFile('photo') ? $request->file('photo')->storeAs('stays/' . $restaurant->id, Str::random(20) . '.' . $request->file('photo')->extension(), 'public') : null;
        }
        $extra->save();
        return redirect()->route('app.stays.extras', $restaurant)->with('ok', $extra->name . ' saved.');
    }

    public function deleteExtra(Restaurant $restaurant, StayExtra $extra)
    {
        abort_unless($extra->restaurant_id === $restaurant->id, 404);
        $extra->delete();
        return back()->with('ok', 'Deleted.');
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'stays_pay' => 'required|in:deposit,full,guarantee,arrival', 'stays_deposit' => 'required|in:night,percent', 'stays_deposit_percent' => 'required|integer|min:1|max:100',
            'stays_cancel_days' => 'required|integer|min:-1|max:90', 'stays_noshow' => 'required|in:night,full,none',
            'stays_checkin' => 'required|date_format:H:i', 'stays_checkout' => 'required|date_format:H:i', 'stays_ahead_days' => 'required|integer|min:7|max:730',
            'stays_reminder_days' => 'required|integer|min:0|max:14', 'stays_policy' => 'nullable|string|max:2000', 'stays_rules' => 'nullable|string|max:2000',
            'stays_room_service_note' => 'nullable|string|max:200', 'stays_notice' => 'nullable|string|max:400',
            'stays_pet_fee' => 'nullable|numeric|min:0|max:500', 'stays_requests' => 'nullable|string|max:1500',
            'stays_hero' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192', 'stays_dining_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
        ]);
        // The booking page's main photo of the place, and a photo for the Dining tile.
        foreach (['stays_hero', 'stays_dining_photo'] as $k) {
            unset($d[$k]);
            $old = $restaurant->setting($k);
            if ($request->hasFile($k) || $request->boolean('remove_' . $k)) {
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
                $d[$k] = $request->hasFile($k) ? $request->file($k)->storeAs('stays/' . $restaurant->id, Str::random(20) . '.' . $request->file($k)->extension(), 'public') : null;
            }
        }
        $d['stays_pet_fee'] = (int) round(((float) ($d['stays_pet_fee'] ?? 0)) * 100);
        $d['stays_on'] = $request->boolean('stays_on');
        $d['stays_dining'] = $request->boolean('stays_dining');
        if ($request->has('stays_outlets_set')) {
            $ok = collect([$restaurant->id])->merge($restaurant->group_id ? \App\Models\Restaurant::where('group_id', $restaurant->group_id)->pluck('id') : [])->all();
            $d['stays_outlets'] = array_values(array_intersect(array_map('intval', (array) $request->input('stays_outlets', [])), $ok));
        }
        $d['stays_room_service'] = $request->boolean('stays_room_service');
        $restaurant->settings = array_merge($restaurant->settings ?? [], $d);
        $restaurant->save();
        return back()->with('ok', 'Saved.');
    }

    private function makeUnit(Restaurant $r, StayType $type, string $name): StayUnit
    {
        $u = new StayUnit(['stay_type_id' => $type->id, 'name' => $name, 'sort' => (int) $type->units()->max('sort') + 1]);
        $u->restaurant_id = $r->id;
        $u->ical_token = Str::random(40);
        $u->save();
        return $u;
    }
}
