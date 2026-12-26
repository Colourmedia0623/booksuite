<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\MenuImport;
use Illuminate\Http\Request;

/** Upload a menu as a PDF or photo; AI turns it into a menu with sections and dishes. */
class MenuImportController extends Controller
{
    public function store(Request $request, Restaurant $restaurant)
    {
        $request->validate([
            'file' => 'required|file|max:30720|mimes:pdf,jpg,jpeg,png,webp',
            'name' => 'nullable|string|max:80',
        ], ['file.mimes' => 'Upload a PDF, or a photo of the menu (JPG or PNG).', 'file.max' => 'That file is over 30MB. Try a smaller PDF.']);
        $id = MenuImport::start($restaurant, $request->file('file'), $request->input('name'));
        return redirect()->route('app.menu.import.show', [$restaurant, $id]);
    }

    public function show(Request $request, Restaurant $restaurant, string $id)
    {
        $st = MenuImport::status($restaurant, $id);
        if ($request->wantsJson()) {
            return response()->json($st ?? ['state' => 'gone']);
        }
        if (($st['state'] ?? null) === 'done') {
            return redirect()->route('app.menu', [$restaurant, 'menu' => $st['menu']])
                ->with('ok', "Your menu is in: {$st['sections']} sections and {$st['items']} dishes. It’s hidden from guests until you’ve checked the names, prices and allergens. Then tick “Show on the public menu” in the menu’s settings.");
        }
        return view('app.menu-import', ['st' => $st, 'id' => $id]);
    }
}
