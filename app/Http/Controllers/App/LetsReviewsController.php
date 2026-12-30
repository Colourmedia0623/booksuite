<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\StayReview;
use Illuminate\Http\Request;

/** Guest reviews of the places: read them, reply, hide one from the website, or show it again. */
class LetsReviewsController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $q = StayReview::where('restaurant_id', $restaurant->id)->with('type')->latest();
        if ($request->filled('type')) {
            $q->where('stay_type_id', (int) $request->query('type'));
        }
        return view('app.lets.reviews', ['reviews' => $q->paginate(40)->withQueryString(), 'types' => $restaurant->stayTypes()->orderBy('name')->get(['id', 'name']),
            'sums' => StayReview::summaries($restaurant)]);
    }

    public function save(Request $request, Restaurant $restaurant, StayReview $review)
    {
        abort_unless($review->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['reply' => 'nullable|string|max:2000', 'hidden' => 'nullable|boolean']);
        if ($request->has('reply')) {
            $review->reply = trim((string) ($d['reply'] ?? '')) ?: null;
        }
        if ($request->has('hidden')) {
            $review->hidden = $request->boolean('hidden');
        }
        $review->save();
        return back()->with('ok', __('Saved.'));
    }
}
