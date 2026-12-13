<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\StockItem;
use Illuminate\Http\Request;

/** Barcode labels for things sold on the till, and in-store barcodes for products that don't have one. */
class StockLabelsController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $items = $restaurant->stockItems()->where('active', true)
            ->where(fn ($q) => $q->where('sell_on_till', true)->orWhereNotNull('code'))
            ->orderBy('category')->orderBy('name')->get();
        return view('app.stock-labels', ['items' => $items, 'cats' => StockItem::CATEGORIES]);
    }

    /**
     * Gives every product sold on the till without a barcode its own in-store EAN-13 (starting 2,
     * the range kept for shops' own use), so it can be labelled and scanned.
     */
    public function makeCodes(Restaurant $restaurant)
    {
        $n = 0;
        foreach ($restaurant->stockItems()->where('active', true)->where('sell_on_till', true)->where(fn ($q) => $q->whereNull('code')->orWhere('code', ''))->get() as $i) {
            $i->code = self::inStore($restaurant->id, $i->id);
            $i->save();
            $n++;
        }
        return back()->with('ok', $n ? $n . ' product' . ($n === 1 ? '' : 's') . ' now ha' . ($n === 1 ? 's a barcode' : 've barcodes') . '.' : 'Every product sold on the till already has a barcode.');
    }

    public static function inStore(int $restaurantId, int $itemId): string
    {
        $body = '2' . str_pad((string) ($restaurantId % 10000), 4, '0', STR_PAD_LEFT) . str_pad((string) ($itemId % 10000000), 7, '0', STR_PAD_LEFT);
        $sum = 0;
        foreach (str_split($body) as $k => $d) {
            $sum += (int) $d * ($k % 2 ? 3 : 1);
        }
        return $body . ((10 - $sum % 10) % 10);
    }
}
