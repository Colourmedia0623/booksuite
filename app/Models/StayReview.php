<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A guest's review of a place they stayed in: stars, a few words, and the business's reply. */
class StayReview extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['stayed_on' => 'immutable_date', 'hidden' => 'boolean', 'rating' => 'integer'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
    public function stay() { return $this->belongsTo(Stay::class); }

    /** Average and count for each place: [type_id => ['avg' => 4.8, 'n' => 12]]. */
    public static function summaries(Restaurant $r): array
    {
        return self::where('restaurant_id', $r->id)->where('hidden', false)->whereNotNull('stay_type_id')
            ->selectRaw('stay_type_id, AVG(rating) a, COUNT(*) n')->groupBy('stay_type_id')->get()
            ->mapWithKeys(fn ($x) => [(int) $x->stay_type_id => ['avg' => round((float) $x->a, 1), 'n' => (int) $x->n]])->all();
    }

    /** Five stars as text-free SVG, filled to the rating. */
    public static function stars(float $rating, int $size = 15): string
    {
        $out = '';
        for ($i = 1; $i <= 5; $i++) {
            $fill = $rating >= $i ? 1 : ($rating > $i - 1 ? $rating - ($i - 1) : 0);
            $id = 'st' . substr(md5($rating . $i . $size . mt_rand()), 0, 8);
            $d = 'M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z';
            $out .= '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" aria-hidden="true"><defs><clipPath id="' . $id . '"><rect x="0" y="0" width="' . round(24 * $fill, 2) . '" height="24"/></clipPath></defs>'
                . '<path d="' . $d . '" fill="currentColor" fill-opacity=".22"/>' . ($fill > 0 ? '<path d="' . $d . '" fill="currentColor" clip-path="url(#' . $id . ')"/>' : '') . '</svg>';
        }
        return '<span class="stars" role="img" aria-label="' . e(__(':v1 out of 5', ['v1' => rtrim(rtrim(number_format($rating, 1), '0'), '.')])) . '">' . $out . '</span>';
    }
}
