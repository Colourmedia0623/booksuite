<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CardReader;
use App\Models\Device;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Devices: card machines, receipt printers with their cash drawers, and kitchen and bar printers. */
class DevicesController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.settings.devices', [
            'restaurant' => $restaurant,
            'devices' => Device::where('restaurant_id', $restaurant->id)->with('till')->orderByRaw("FIELD(kind, 'receipt', 'kitchen', 'bar')")->orderBy('name')->get(),
            'readers' => CardReader::where('restaurant_id', $restaurant->id)->with('till')->orderBy('name')->get(),
            'tills' => $restaurant->tills()->where('active', true)->orderBy('id')->get(),
        ]);
    }

    private function rules(Restaurant $r): array
    {
        return [
            'kind' => ['required', Rule::in(array_keys(Device::KINDS))],
            'name' => 'required|string|max:80',
            'connection' => ['required', Rule::in(array_keys(Device::CONNECTIONS))],
            // A printer's address on the venue's own network: 192.168.1.50, or a name like printer.local, with an optional port.
            'address' => ['nullable', 'required_unless:connection,browser', 'string', 'max:120', 'regex:/^(https?:\/\/)?[A-Za-z0-9.\-]+(:\d{1,5})?\/?$/'],
            'width' => 'required|in:58,80',
            'drawer' => 'nullable|boolean',
            'till_id' => ['nullable', 'integer', Rule::exists('tills', 'id')->where('restaurant_id', $r->id)],
        ];
    }

    private function clean(array $d): array
    {
        $addr = $d['connection'] === 'browser' ? null : preg_replace('#^https?://#', '', rtrim((string) ($d['address'] ?? ''), '/'));
        return ['kind' => $d['kind'], 'name' => $d['name'], 'connection' => $d['connection'], 'address' => $addr ?: null, 'width' => (int) $d['width'],
            'drawer' => $d['kind'] === 'receipt' && ! empty($d['drawer']), 'till_id' => $d['kind'] === 'receipt' ? ($d['till_id'] ?? null) : null];
    }

    private const MSG = ['address.regex' => 'Enter the printer’s address on your network, like 192.168.1.50.', 'address.required_unless' => 'Enter the printer’s address on your network, like 192.168.1.50.'];

    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate($this->rules($restaurant), self::MSG);
        $dev = new Device($this->clean($d));
        $dev->restaurant_id = $restaurant->id;
        $dev->save();
        return redirect()->route('app.settings.devices', $restaurant)->with('ok', $dev->name . ' added. Use “Print a test” to check it from this device.');
    }

    public function update(Request $request, Restaurant $restaurant, Device $device)
    {
        abort_unless($device->restaurant_id === $restaurant->id, 404);
        $d = $request->validate($this->rules($restaurant), self::MSG);
        $device->update($this->clean($d));
        return back()->with('ok', $device->name . ' saved.');
    }

    public function remove(Restaurant $restaurant, Device $device)
    {
        abort_unless($device->restaurant_id === $restaurant->id, 404);
        $device->delete();
        return back()->with('ok', $device->name . ' removed.');
    }
}
