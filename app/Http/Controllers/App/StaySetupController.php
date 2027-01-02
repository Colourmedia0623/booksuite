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
        $kind = array_key_exists((string) request('kind'), StayType::KINDS) ? (string) request('kind') : 'room';
        $holiday = ! in_array($kind, ['room', 'dorm'], true);
        $type ??= new StayType(['kind' => $kind, 'sleeps' => $holiday ? 4 : 2, 'included' => $holiday ? 4 : 2, 'min_nights' => $holiday ? 3 : 1, 'max_nights' => 28, 'breakfast' => 'none', 'active' => true]);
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
            'photos' => 'nullable|array|max:12', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:6144', 'remove_photos' => 'nullable|array',
            'units' => 'nullable|integer|min:0|max:200',
            'depart_days' => 'nullable|array', 'depart_days.*' => 'integer|min:1|max:7',
            'breaks' => 'nullable|array|max:6', 'breaks.*.name' => 'nullable|string|max:40', 'breaks.*.start' => 'nullable|integer|min:1|max:7', 'breaks.*.nights' => 'nullable|integer|min:1|max:28',
            'gap_min' => 'nullable|integer|min:1|max:14', 'max_dogs' => 'nullable|integer|min:1|max:10', 'dog_notes' => 'nullable|string|max:255',
            'summary' => 'nullable|string|max:200', 'town' => 'nullable|string|max:80', 'area' => 'nullable|string|max:80', 'postcode' => 'nullable|string|max:12',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180', 'bedrooms' => 'nullable|integer|min:0|max:40', 'bathrooms' => 'nullable|integer|min:0|max:40', 'size_m2' => 'nullable|integer|min:1|max:5000', 'banner' => 'nullable|string|max:120', 'banner_until' => 'nullable|date', 'price_show' => 'nullable|in:night,week', 'week_price' => 'nullable|numeric|min:0|max:100000',
            'check_in' => 'nullable|string|max:20', 'check_out' => 'nullable|string|max:20',
            'stay_owner_id' => 'nullable|integer', 'commission_pct' => 'nullable|numeric|min:0|max:100',
            'highlights' => 'nullable|string|max:1500', 'sections' => 'nullable|array|max:6', 'sections.*.heading' => 'nullable|string|max:60', 'sections.*.body' => 'nullable|string|max:3000',
            'house_rules' => 'nullable|string|max:2000', 'nearby' => 'nullable|string|max:1500', 'damage' => 'nullable|numeric|min:0|max:10000',
            'arrival_info' => 'nullable|string|max:3000', 'guide' => 'nullable|array|max:8', 'guide.*.heading' => 'nullable|string|max:60', 'guide.*.body' => 'nullable|string|max:3000',
        ]);
        $lines = fn ($v) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $v)), fn ($x) => $x !== ''));
        $owner = ! empty($d['stay_owner_id']) ? $restaurant->stayOwners()->find((int) $d['stay_owner_id']) : null;
        $type ??= new StayType();
        $type->fill([
            'name' => $d['name'], 'kind' => $d['kind'], 'description' => $d['description'] ?? null, 'sleeps' => $d['sleeps'], 'included' => min($d['included'], $d['sleeps']),
            'extra_guest_pence' => (int) round(($d['extra_guest'] ?? 0) * 100), 'price_pence' => (int) round($d['price'] * 100),
            'weekend_pence' => isset($d['weekend']) && $d['weekend'] !== null ? (int) round($d['weekend'] * 100) : null,
            'min_nights' => $d['min_nights'], 'max_nights' => max($d['min_nights'], $d['max_nights']),
            'arrival_days' => ! empty($d['arrival_days']) && count($d['arrival_days']) < 7 ? array_values(array_map('intval', $d['arrival_days'])) : null,
            'breakfast' => $d['breakfast'], 'breakfast_pence' => (int) round(($d['breakfast_price'] ?? 0) * 100),
            'beds' => $d['beds'] ?? null, 'amenities' => $d['amenities'] ?? [], 'pets' => $request->boolean('pets'), 'choose_room' => $request->boolean('choose_room'), 'active' => $request->boolean('active', true),
            'depart_days' => ! empty($d['depart_days']) && count($d['depart_days']) < 7 ? array_values(array_map('intval', $d['depart_days'])) : null,
            'breaks' => collect($d['breaks'] ?? [])->filter(fn ($b) => ! empty($b['start']) && ! empty($b['nights']))->map(fn ($b) => ['name' => trim((string) ($b['name'] ?? '')), 'start' => (int) $b['start'], 'nights' => (int) $b['nights']])->values()->all() ?: null,
            'breaks_only' => $request->boolean('breaks_only'), 'gap_fill' => $request->boolean('gap_fill'), 'gap_min' => (int) ($d['gap_min'] ?? 2),
            'max_dogs' => $d['max_dogs'] ?? null, 'dog_notes' => $d['dog_notes'] ?? null, 'smoking' => $request->boolean('smoking'),
            'summary' => $d['summary'] ?? null, 'town' => $d['town'] ?? null, 'area' => $d['area'] ?? null, 'postcode' => isset($d['postcode']) ? strtoupper(trim($d['postcode'])) : null,
            'lat' => $d['lat'] ?? null, 'lng' => $d['lng'] ?? null, 'bedrooms' => $d['bedrooms'] ?? null, 'bathrooms' => $d['bathrooms'] ?? null, 'size_m2' => $d['size_m2'] ?? null, 'banner' => trim((string) ($d['banner'] ?? '')) ?: null, 'banner_until' => $d['banner_until'] ?? null, 'price_show' => $d['price_show'] ?? 'night', 'week_pence' => isset($d['week_price']) && $d['week_price'] !== null && $d['week_price'] !== '' ? (int) round($d['week_price'] * 100) : null, 'price_from' => $request->boolean('price_from'),
            'check_in' => $d['check_in'] ?? null, 'check_out' => $d['check_out'] ?? null,
            'highlights' => $lines($d['highlights'] ?? '') ?: null,
            'sections' => collect($d['sections'] ?? [])->filter(fn ($x) => trim((string) ($x['heading'] ?? '')) !== '' || trim((string) ($x['body'] ?? '')) !== '')->map(fn ($x) => ['heading' => trim((string) ($x['heading'] ?? '')), 'body' => trim((string) ($x['body'] ?? ''))])->values()->all() ?: null,
            'house_rules' => $d['house_rules'] ?? null,
            'arrival_info' => trim((string) ($d['arrival_info'] ?? '')) ?: null,
            'key_safe' => $request->boolean('key_safe'),
            'guide' => collect($d['guide'] ?? [])->filter(fn ($x) => trim((string) ($x['heading'] ?? '')) !== '' || trim((string) ($x['body'] ?? '')) !== '')->map(fn ($x) => ['heading' => trim((string) ($x['heading'] ?? '')), 'body' => trim((string) ($x['body'] ?? ''))])->values()->all() ?: null,
            'nearby' => collect($lines($d['nearby'] ?? ''))->map(function ($l) { $p = preg_split('/\s+[—–-]\s+/u', $l, 2); return ['name' => trim($p[0]), 'distance' => trim($p[1] ?? '')]; })->all() ?: null,
        ]);
        if ($request->has('damage')) {
            $type->damage_pence = isset($d['damage']) && $d['damage'] !== '' && (float) $d['damage'] > 0 ? (int) round($d['damage'] * 100) : null;
        }
        if ($request->has('commission_pct')) {
            $type->stay_owner_id = $owner?->id;
            $type->commission_pct = isset($d['commission_pct']) && $d['commission_pct'] !== '' ? $d['commission_pct'] : null;
        }
        $photos = array_values(array_diff((array) $type->photos, (array) ($d['remove_photos'] ?? [])));
        foreach ((array) $request->file('photos', []) as $f) {
            $photos[] = $f->storeAs('stays/' . $restaurant->id, Str::random(20) . '.' . $f->extension(), 'public');
        }
        foreach (array_diff((array) $type->photos, $photos) as $gone) {
            Storage::disk('public')->delete($gone);
        }
        $type->photos = array_slice($photos, 0, 30);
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
        // A holiday property goes back to the Holiday lets module; rooms to Rooms & prices.
        if ($restaurant->allows('lets') && ! in_array($type->kind, ['room', 'dorm'], true)) {
            return redirect()->route('app.lets.index', $restaurant)->with('ok', $type->name . ' saved.');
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
            'price' => 'required|numeric|min:0|max:100000', 'weekend' => 'nullable|numeric|min:0|max:100000', 'week' => 'nullable|numeric|min:0|max:1000000', 'min_nights' => 'nullable|integer|min:1|max:60',
            'arrival_days' => 'nullable|array', 'arrival_days.*' => 'integer|min:1|max:7', 'breaks_only' => 'nullable|in:0,1']);
        $type->rates()->create(['name' => $d['name'], 'date_from' => $d['date_from'], 'date_to' => $d['date_to'], 'price_pence' => (int) round($d['price'] * 100),
            'weekend_pence' => isset($d['weekend']) ? (int) round($d['weekend'] * 100) : null, 'week_pence' => isset($d['week']) ? (int) round($d['week'] * 100) : null, 'min_nights' => $d['min_nights'] ?? null,
            'arrival_days' => ! empty($d['arrival_days']) && count($d['arrival_days']) < 7 ? array_values(array_map('intval', $d['arrival_days'])) : null,
            'breaks_only' => isset($d['breaks_only']) && $d['breaks_only'] !== '' ? (bool) $d['breaks_only'] : null]);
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
        $extra->fill(['name' => $d['name'], 'description' => $d['description'] ?? null, 'price_pence' => (int) round($d['price'] * 100), 'per' => $d['per'], 'active' => $request->boolean('active', true), 'pets_only' => $request->boolean('pets_only'),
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
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['stays_saved' => true]);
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
