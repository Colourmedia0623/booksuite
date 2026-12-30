<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\StayPackage;
use App\Models\StayPromo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Promo codes, special offers and packages for rooms & stays. */
class StayOffersController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.stays.offers', [
            'promos' => $restaurant->stayPromos()->get(),
            'packages' => $restaurant->stayPackages()->get(),
            'types' => $restaurant->stayTypes()->get(),
            'extras' => $restaurant->stayExtras()->where('active', true)->get(),
            'used' => \App\Models\Stay::where('restaurant_id', $restaurant->id)->whereNotNull('promo_id')->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
                ->selectRaw('promo_id, count(*) as n, sum(total_pence) as total')->groupBy('promo_id')->get()->keyBy('promo_id'),
            'pkgUsed' => \App\Models\Stay::where('restaurant_id', $restaurant->id)->whereNotNull('package_id')->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
                ->selectRaw('package_id, count(*) as n, sum(total_pence) as total')->groupBy('package_id')->get()->keyBy('package_id'),
        ]);
    }

    public function savePromo(Request $request, Restaurant $restaurant, ?StayPromo $promo = null)
    {
        abort_unless(! $promo || $promo->restaurant_id === $restaurant->id, 404);
        $d = $request->validate([
            'name' => 'required|string|max:80',
            'code' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/', Rule::unique('stay_promos', 'code')->where('restaurant_id', $restaurant->id)->ignore($promo?->id)],
            'kind' => 'required|in:' . implode(',', array_keys(StayPromo::KINDS)),
            'value' => 'required|numeric|min:0.01|max:100000',
            'type_ids' => 'nullable|array', 'type_ids.*' => 'integer',
            'min_nights' => 'nullable|integer|min:1|max:60',
            'stay_from' => 'nullable|date', 'stay_to' => 'nullable|date|after_or_equal:stay_from', 'book_until' => 'nullable|date', 'within_days' => 'nullable|integer|min:1|max:120',
            'max_uses' => 'nullable|integer|min:1|max:100000',
        ], ['code.regex' => 'Codes can only use letters, numbers and dashes.', 'code.unique' => 'You already have a code with that name.']);
        if ($d['kind'] === 'percent' && $d['value'] > 100) {
            return back()->withErrors(['value' => 'A percentage can’t be more than 100.'])->withInput();
        }
        if ($d['kind'] === 'free_night' && ($d['value'] < 2 || $d['value'] != (int) $d['value'])) {
            return back()->withErrors(['value' => 'For a free night, enter how many nights they stay to get one free (2 or more), e.g. 3 for “stay 3, pay 2”.'])->withInput();
        }
        $promo ??= new StayPromo();
        $promo->fill([
            'name' => $d['name'], 'code' => ! empty($d['code']) ? strtoupper($d['code']) : null, 'kind' => $d['kind'], 'value' => $d['value'],
            'type_ids' => array_values(array_map('intval', $d['type_ids'] ?? [])) ?: null, 'min_nights' => max(1, (int) ($d['min_nights'] ?? 1)),
            'stay_from' => $d['stay_from'] ?? null, 'stay_to' => $d['stay_to'] ?? null, 'book_until' => $d['book_until'] ?? null, 'within_days' => $d['within_days'] ?? null,
            'max_uses' => $d['max_uses'] ?? null, 'active' => $request->boolean('active', true),
        ]);
        if (! $promo->exists) {
            $promo->restaurant_id = $restaurant->id;
        }
        $promo->save();
        return redirect()->route('app.stays.offers', $restaurant)->with('ok', $promo->name . ' saved.');
    }

    public function deletePromo(Restaurant $restaurant, StayPromo $promo)
    {
        abort_unless($promo->restaurant_id === $restaurant->id, 404);
        $promo->uses ? $promo->update(['active' => false]) : $promo->delete();
        return back()->with('ok', $promo->uses ? 'It’s been used, so it’s been switched off instead of deleted.' : 'Deleted.');
    }

    public function savePackage(Request $request, Restaurant $restaurant, ?StayPackage $package = null)
    {
        abort_unless(! $package || $package->restaurant_id === $restaurant->id, 404);
        $d = $request->validate([
            'name' => 'required|string|max:80', 'description' => 'nullable|string|max:500', 'terms' => 'nullable|string|max:2000',
            'type_ids' => 'nullable|array', 'type_ids.*' => 'integer',
            'includes' => 'nullable|array', 'includes.*' => 'integer|min:0|max:10',
            'discount' => 'nullable|numeric|min:0|max:90', 'min_nights' => 'nullable|integer|min:1|max:60',
            'stay_from' => 'nullable|date', 'stay_to' => 'nullable|date|after_or_equal:stay_from',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'badge' => 'nullable|in:' . implode(',', array_keys(StayPackage::BADGES)), 'price' => 'nullable|numeric|min:0|max:100000', 'was' => 'nullable|numeric|min:0|max:100000',
            'treatments_each' => 'nullable|integer|min:0|max:3', 'treatment_ids' => 'nullable|array|max:40', 'treatment_ids.*' => 'integer',
            'lines' => 'nullable|array|max:8', 'lines.*.icon' => 'nullable|in:' . implode(',', array_keys(StayPackage::ICONS)), 'lines.*.text' => 'nullable|string|max:160',
        ]);
        $valid = $restaurant->stayExtras()->pluck('id')->all();
        $includes = collect($d['includes'] ?? [])->filter(fn ($q, $id) => $q > 0 && in_array((int) $id, $valid, true))->mapWithKeys(fn ($q, $id) => [(int) $id => (int) $q])->all();
        $hasLines = collect($d['lines'] ?? [])->contains(fn ($l) => trim((string) ($l['text'] ?? '')) !== '') || (! empty($d['treatment_ids']) && (int) ($d['treatments_each'] ?? 0) > 0);
        if (! $includes && ! $request->boolean('breakfast') && ! $hasLines) {
            return back()->withErrors(['includes' => 'Choose at least one extra (or breakfast) for the package to include.'])->withInput();
        }
        $package ??= new StayPackage();
        $package->fill([
            'name' => $d['name'], 'description' => $d['description'] ?? null, 'terms' => $d['terms'] ?? null, 'nonrefundable' => $request->boolean('nonrefundable'), 'type_ids' => array_values(array_map('intval', $d['type_ids'] ?? [])) ?: null,
            'includes' => $includes, 'breakfast' => $request->boolean('breakfast'), 'discount' => (float) ($d['discount'] ?? 0),
            'min_nights' => max(1, (int) ($d['min_nights'] ?? 1)), 'stay_from' => $d['stay_from'] ?? null, 'stay_to' => $d['stay_to'] ?? null,
            'active' => $request->boolean('active', true),
        ]);
        // The package card (Packages module).
        if ($restaurant->allows('packages')) {
            $package->fill([
                'badge' => $d['badge'] ?? null, 'gift' => $request->boolean('gift', true),
                'price_pence' => isset($d['price']) && $d['price'] !== '' && $d['price'] > 0 ? (int) round($d['price'] * 100) : null,
                'was_pence' => isset($d['was']) && $d['was'] !== '' && $d['was'] > 0 ? (int) round($d['was'] * 100) : null,
                'treatments_each' => (int) ($d['treatments_each'] ?? 0),
                'treatment_ids' => array_values(array_intersect(array_map('intval', $d['treatment_ids'] ?? []), $restaurant->spaServices()->pluck('id')->all())) ?: null,
                'lines' => collect($d['lines'] ?? [])->filter(fn ($l) => trim((string) ($l['text'] ?? '')) !== '')->map(fn ($l) => ['icon' => $l['icon'] ?? '', 'text' => trim($l['text'])])->values()->all() ?: null,
            ]);
        }
        if (! $package->exists) {
            $package->restaurant_id = $restaurant->id;
        }
        if ($request->hasFile('photo')) {
            if ($package->photo) {
                Storage::disk('public')->delete($package->photo);
            }
            $package->photo = $request->file('photo')->storeAs('stays/' . $restaurant->id, Str::random(20) . '.' . $request->file('photo')->extension(), 'public');
        }
        $package->save();
        return redirect()->route('app.stays.offers', $restaurant)->with('ok', $package->name . ' saved.');
    }

    public function deletePackage(Restaurant $restaurant, StayPackage $package)
    {
        abort_unless($package->restaurant_id === $restaurant->id, 404);
        \App\Models\Stay::where('package_id', $package->id)->exists() ? $package->update(['active' => false]) : $package->delete();
        return back()->with('ok', 'Done.');
    }
}
