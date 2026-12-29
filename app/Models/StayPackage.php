<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A room with extras at one price: dinner, bed & breakfast; a romantic break. */
class StayPackage extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['type_ids' => 'array', 'includes' => 'array', 'lines' => 'array', 'treatment_ids' => 'array', 'gift' => 'boolean', 'stay_from' => 'immutable_date', 'stay_to' => 'immutable_date', 'active' => 'boolean', 'nonrefundable' => 'boolean', 'breakfast' => 'boolean', 'discount' => 'float'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    /** The ribbons a package card can wear. */
    public const BADGES = ['best_seller' => 'Best seller', 'special_offer' => 'Special offer', 'new' => 'New', 'limited' => 'Limited time'];

    /** The pictures for "what's included" lines. */
    public const ICONS = ['night' => 'Night', 'meal' => 'Meal', 'spa' => 'Treatment', 'drink' => 'Drink', 'leisure' => 'Facilities', 'tick' => 'Tick'];

    /** A line's picture, guessed from its words when it isn't set: dinner is a meal, a massage a treatment. */
    public static function iconFor(string $text): string
    {
        $t = mb_strtolower($text);
        return match (true) {
            (bool) preg_match('/breakfast|dinner|lunch|supper|tea\b|meal|brunch|tasting|buffet|picnic/', $t) => 'meal',
            (bool) preg_match('/massage|facial|treatment|therapy|manicure|pedicure|ritual|wrap|scrub/', $t) => 'spa',
            (bool) preg_match('/champagne|prosecco|wine|cocktail|gin|fizz|bottle|beer/', $t) => 'drink',
            (bool) preg_match('/spa|pool|sauna|steam|gym|leisure|thermal|hot tub|golf|tennis|club/', $t) => 'leisure',
            (bool) preg_match('/\bnights?\b|accommodation|\bstay\b/', $t) => 'night',
            default => 'tick',
        };
    }

    /**
     * What's included, line by line: the nights, breakfast, each included extra, then the lines written for the card.
     * Each line: [icon, text].
     */
    public function included(): array
    {
        $n = max(1, (int) $this->min_nights);
        $out = [['night', ($n === 1 ? __('1 night') : __(':v1 nights', ['v1' => $n])) . ' ' . __('accommodation')]];
        if ($this->breakfast) {
            $out[] = ['meal', __('Breakfast')];
        }
        $extras = $this->restaurant?->stayExtras()->whereIn('id', array_keys((array) $this->includes))->get() ?? collect();
        foreach ($extras as $x) {
            $q = (int) ($this->includes[$x->id] ?? 1);
            $out[] = [self::iconFor($x->name), ($q > 1 ? $q . ' × ' : '') . $x->name];
        }
        if ($this->treatments_each > 0 && $this->treatmentChoices()->isNotEmpty()) {
            $mins = $this->treatmentChoices()->pluck('duration_min')->unique();
            $out[] = ['spa', __('Choose :v1 × :v2 treatment each', ['v1' => (int) $this->treatments_each, 'v2' => $mins->count() === 1 ? $mins->first() . '-minute' : __('spa')])];
        }
        foreach ((array) $this->lines as $l) {
            $text = trim((string) ($l['text'] ?? ''));
            if ($text !== '') {
                $out[] = [isset(self::ICONS[$l['icon'] ?? '']) ? $l['icon'] : self::iconFor($text), $text];
            }
        }
        return $out;
    }

    /** The treatments guests choose from (Packages module), in the venue's order. */
    public function treatmentChoices()
    {
        if (! $this->treatment_ids || ! $this->restaurant) {
            return collect();
        }
        return $this->relationLoaded('choices') ? $this->getRelation('choices') : tap($this->restaurant->spaServices()->where('active', true)->whereIn('id', (array) $this->treatment_ids)->orderBy('sort')->orderBy('name')->get(), fn ($c) => $this->setRelation('choices', $c));
    }

    /** What's included, grouped under headings for the details panel and the package page: [heading => [[icon, text]]]. */
    public function grouped(): array
    {
        $names = ['night' => __('Your stay'), 'spa' => __('Treatments'), 'meal' => __('Meals'), 'drink' => __('Drinks'), 'leisure' => __('Facilities'), 'tick' => __('Also included')];
        $out = [];
        foreach ($this->included() as $line) {
            $out[$names[$line[0]] ?? $names['tick']][] = $line;
        }
        $out = array_replace(array_intersect_key(array_flip(array_values($names)), $out), $out);
        if ($this->treatments_each > 0 && $this->treatmentChoices()->isNotEmpty()) {
            $choices = $this->treatmentChoices()->map(fn ($x) => ['spa', $x->name . ' (' . $x->duration_min . ' min)'])->all();
            $at = array_search(__('Treatments'), array_keys($out), true);
            $out = $at === false ? $out + [__('Treatment choices') => $choices]
                : array_slice($out, 0, $at + 1, true) + [__('Treatment choices') => $choices] + array_slice($out, $at + 1, null, true);
        }
        return $out;
    }

    /** The chips at the top of a card: nights, meals, treatments. */
    public function chips(): array
    {
        $inc = collect($this->included());
        $n = max(1, (int) $this->min_nights);
        $meals = $inc->where(0, 'meal')->count();
        $spa = $inc->where(0, 'spa')->count();
        return array_values(array_filter([
            ['night', $n === 1 ? __('1 night') : __(':v1 nights', ['v1' => $n])],
            $meals ? ['meal', $meals === 1 ? __('1 meal') : __(':v1 meals', ['v1' => $meals])] : null,
            $spa ? ['spa', $spa === 1 ? __('1 treatment') : __(':v1 treatments', ['v1' => $spa])] : null,
        ]));
    }

    /**
     * The "From" price a person: set by hand, or worked out from the cheapest room it's for, for two people,
     * on the first night it can start. Null when it can't be worked out.
     */
    public function fromPence(): ?int
    {
        if ($this->price_pence) {
            return (int) $this->price_pence;
        }
        $r = $this->restaurant;
        if (! $r) {
            return null;
        }
        $engine = app(\App\Services\StayEngine::class);
        $n = max(1, (int) $this->min_nights);
        $start = $r->wallNow()->startOfDay()->addDay();
        if ($this->stay_from && $this->stay_from->gt($start)) {
            $start = $this->stay_from;
        }
        $start = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $start->format('Y-m-d'), 'UTC');
        $types = $r->stayTypes()->where('active', true)->when($this->type_ids, fn ($q) => $q->whereIn('id', (array) $this->type_ids))->get();
        $best = null;
        foreach ($types as $t) {
            for ($i = 0; $i < 14; $i++) {
                $a = $start->addDays($i);
                if (! $engine->packageFits($this, $t, $a, $n)) {
                    continue;
                }
                try {
                    $q = $engine->quote($t, $a, $a->addDays($n), 2, 0, [], false, 0, ['package' => $this, 'auto' => false]);
                } catch (\Throwable) {
                    continue;
                }
                if (empty($q['problem']) && $q['total'] > 0) {
                    $best = min($best ?? PHP_INT_MAX, (int) ceil($q['total'] / 2));
                    break;
                }
            }
        }
        return $best;
    }
}
