<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\FunctionBooking;
use App\Support\WeddingPlan;
use Illuminate\Http\Request;

/** A couple's wedding website: a welcome, the day's details, and a form for guests to say if they can come. Never shows who else is invited. */
class WeddingSiteController extends Controller
{
    private function find(Request $request, string $slug): array
    {
        $f = FunctionBooking::where('site_slug', $slug)->where('type', 'wedding')->whereNotNull('accepted_at')->whereNotIn('status', ['cancelled', 'lost'])->with('restaurant', 'space')->firstOrFail();
        $site = (array) (WeddingPlan::planner($f)['site'] ?? []);
        $preview = hash_equals($f->token, (string) $request->query('preview'));
        // A demo copy's website is only ever a preview for the visitor who made it.
        abort_unless((! empty($site['published']) && $f->status !== 'demo') || $preview, 404);
        abort_unless($f->restaurant->allows('weddings'), 404);
        return [$f, $site, $preview];
    }

    public function show(Request $request, string $slug)
    {
        [$f, $site, $preview] = $this->find($request, $slug);
        return response()->view('public.wedsite', ['f' => $f, 'r' => $f->restaurant, 'site' => $site, 'preview' => $preview, 'open' => $this->open($f, $site),
            'meals' => (array) (WeddingPlan::planner($f)['meals'] ?? []), 'courses' => WeddingPlan::courses($f)])->header('X-Robots-Tag', 'noindex')
            ->header('X-Frame-Options', 'SAMEORIGIN')->header('Content-Security-Policy', "frame-ancestors 'self'");
    }

    private function open(FunctionBooking $f, array $site): bool
    {
        $today = $f->restaurant->wallNow()->startOfDay();
        return ! empty($site['replies']) && ! $f->planningLocked() && (empty($site['reply_by']) || ! \Carbon\CarbonImmutable::parse($site['reply_by'])->lt($today));
    }

    /** A guest replies. Their name is matched to the guest list (so the couple's list updates); a new name is added. */
    public function reply(Request $request, string $slug)
    {
        [$f, $site] = $this->find($request, $slug);
        if ($request->filled('website')) { // bots fill hidden fields
            return redirect()->route('public.wedsite', $slug)->with('ok', 'Thank you.');
        }
        abort_unless($this->open($f, $site), 422, 'Replies have closed. Please contact the couple.');
        $meals = (array) (WeddingPlan::planner($f)['meals'] ?? []);
        $d = $request->validate(['name' => 'required|string|max:120', 'coming' => 'required|in:yes,no', 'meal' => 'nullable|string|max:80',
            'dietary' => 'nullable|string|max:200', 'email' => 'nullable|email|max:190', 'message' => 'nullable|string|max:500',
            'others' => 'nullable|array|max:8', 'others.*.name' => 'nullable|string|max:120', 'others.*.meal' => 'nullable|string|max:80', 'others.*.dietary' => 'nullable|string|max:200',
            'choices' => 'nullable|array', 'others.*.choices' => 'nullable|array']);
        $courses = WeddingPlan::courses($f);
        $people = array_merge([['name' => $d['name'], 'meal' => $d['meal'] ?? null, 'dietary' => $d['dietary'] ?? null, 'email' => $d['email'] ?? null, 'choices' => (array) $request->input('choices')]],
            array_values(array_filter((array) ($d['others'] ?? []), fn ($o) => trim((string) ($o['name'] ?? '')) !== '')));
        $added = $f->guestList()->where('notes', 'like', 'Replied on your website%')->count();
        foreach ($people as $i => $p) {
            $name = mb_substr(trim(strip_tags($p['name'])), 0, 120);
            $g = $f->guestList()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
            $fields = ['rsvp' => $d['coming'], 'meal' => $d['coming'] === 'yes' ? (in_array($p['meal'] ?? null, $meals, true) || ! $meals ? mb_substr((string) ($p['meal'] ?? ''), 0, 80) ?: null : null) : null,
                'dietary' => mb_substr(strip_tags((string) ($p['dietary'] ?? '')), 0, 200) ?: null] + ($d['coming'] === 'no' ? ['table_key' => null] : []);
            if (! empty($p['email'])) { $fields['email'] = $p['email']; }
            if ($courses) {
                $fields = ($d['coming'] === 'yes' ? \App\Support\GuestList::cleanChoices($f, (array) ($p['choices'] ?? [])) : ['choices' => null, 'meal' => null]) + $fields;
            }
            if ($g) {
                $g->update($fields);
            } elseif ($added < 400) {
                $f->guestList()->create($fields + ['name' => $name, 'invite' => 'day', 'notes' => 'Replied on your website' . ($i ? ' with ' . $d['name'] : ''), 'sort' => (int) $f->guestList()->max('sort') + 1]);
                $added++;
            }
        }
        if (! empty($d['message'])) {
            $note = trim(($site['notes'] ?? '') . "\n" . $d['name'] . ': ' . strip_tags($d['message']));
            $p = WeddingPlan::planner($f);
            $p['site']['notes'] = mb_substr($note, -4000);
            $f->update(['planner' => $p]);
        }
        return redirect()->route('public.wedsite', $slug)->with('ok', $d['coming'] === 'yes' ? 'Thank you! We can’t wait to celebrate with you.' : 'Thank you for letting us know. You’ll be missed.');
    }
}
