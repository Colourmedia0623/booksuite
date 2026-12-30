<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\FunctionBooking;
use App\Models\Restaurant;
use App\Services\Functions;
use App\Services\Payments;
use Illuminate\Http\Request;

/** The client's proposal: what's included, the price, accepting it, and paying the deposit and balance online. */
class ProposalController extends Controller
{
    public function __construct(private Functions $fn) {}

    private function find(Restaurant $r, string $token): FunctionBooking
    {
        $f = FunctionBooking::where('restaurant_id', $r->id)->where('token', $token)->firstOrFail();
        abort_if(in_array($f->status, ['lost'], true), 404);
        return $f->load('items', 'payments', 'space', 'guestList');
    }

    public function show(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        if ($request->query('paid') && ($sid = $request->query('session_id')) && app(Payments::class)->enabled($restaurant)) {
            $p = \App\Models\FunctionPayment::where('function_booking_id', $f->id)->where('stripe_session', $sid)->first();
            if ($p && ! $p->paid_at) {
                try {
                    $this->fn->markPaid(app(Payments::class)->stripe($restaurant)->checkout->sessions->retrieve($sid));
                } catch (\Throwable $e) {
                    report($e);
                }
                $f = $this->find($restaurant, $token);
            }
        }
        $addons = $f->accepted_at ? $restaurant->functionExtras()->where('active', true)->where('addon', true)->orderBy('kind')->orderBy('sort')->orderBy('name')->get()->filter(fn ($x) => $x->offeredFor($f->type))->values() : collect();
        if ($request->query('tab') === 'website' && $f->accepted_at && $f->isWedding() && ! $f->site_slug) {
            $f->update(['site_slug' => \App\Support\WeddingPlan::freeSlug($f)]);
        }
        $thread = \App\Models\Conversation::where('restaurant_id', $restaurant->id)->where('function_booking_id', $f->id)->with('messages')->latest('id')->first();
        return view('public.proposal', ['r' => $restaurant, 'f' => $f, 'online' => $restaurant->connect_ready && app(Payments::class)->enabled($restaurant), 'addons' => $addons,
            'thread' => $thread, 'spreadMost' => $restaurant->setting('functions_spread') !== false && $f->accepted_at ? $this->fn->spreadMonths($f) : 0,
            'tab' => in_array($request->query('tab'), ['plan', 'pay', 'guests', 'seating', 'extras', 'checklist', 'budget', 'suppliers', 'website', 'messages', 'menu'], true) ? $request->query('tab') : null]);
    }

    private function back(Restaurant $r, FunctionBooking $f, string $tab, string $msg)
    {
        return redirect()->to(route('public.proposal', [$r, $f->token, 'tab' => $tab]))->with('ok', $msg);
    }

    /** Pay any amount towards what's left, or spread it into monthly instalments. */
    public function payAmount(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        abort_unless($f->accepted_at && ! in_array($f->status, ['cancelled', 'completed'], true), 422);
        if ($f->status === 'demo') {
            return $this->back($restaurant, $f, 'pay', 'This is a demo, so nothing was paid or changed.');
        }
        if ($request->filled('months')) {
            abort_if($restaurant->setting('functions_spread') === false, 403);
            $this->fn->spread($f, (int) $request->input('months'));
            $this->fn->tellVenue($f, 'Payments spread monthly', $f->client_name . ' chose to spread what’s left over ' . (int) $request->input('months') . ' monthly instalments in their portal.');
            return $this->back($restaurant, $f, 'pay', 'Done. Your payments are now monthly.');
        }
        $due = $f->due();
        $min = min($due, 1000);
        $d = $request->validate(['amount' => 'required|numeric|min:' . ($min / 100) . '|max:' . ($due / 100)], ['amount.min' => 'The smallest payment is ' . \App\Models\Booking::money($min, $restaurant) . '.', 'amount.max' => 'That’s more than is left to pay.']);
        return redirect()->away($this->fn->checkoutAmount($f, (int) round($d['amount'] * 100)));
    }

    public function addon(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        abort_unless($f->accepted_at, 422);
        abort_if($f->planningLocked(), 422, 'It’s too close to the day to change this online. Please get in touch.');
        if ($request->filled('remove')) {
            $i = $f->items->firstWhere('id', (int) $request->input('remove'));
            abort_unless($i, 404);
            $this->fn->removeAddon($f, $i);
            return $this->back($restaurant, $f, 'extras', $i->name . ' removed.');
        }
        $x = $restaurant->functionExtras()->findOrFail((int) $request->input('extra'));
        $this->fn->addAddon($f, $x);
        return $this->back($restaurant, $f, 'extras', $x->name . ' added. Your payments have been updated.');
    }

    public function guests(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        $msg = \App\Support\GuestList::apply($f, $request, false);
        return $request->expectsJson() ? response()->json(['ok' => true, 'msg' => $msg]) : $this->back($restaurant, $f, ($request->input('do') === 'choices' ? 'menu' : (in_array($request->input('do'), ['seat', 'table_add', 'table_edit', 'table_remove'], true) || $request->filled('table') ? 'seating' : 'guests')), $msg);
    }

    /** The couple's wedding website: words, photo, web address, publish, and whether guests can reply on it. */
    public function site(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        abort_unless($f->accepted_at && $f->isWedding(), 404);
        $d = $request->validate(['title' => 'required|string|max:120', 'names' => 'required|string|max:120', 'text' => 'nullable|string|max:5000', 'contact' => 'nullable|string|max:1000',
            'slug' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', \Illuminate\Validation\Rule::unique('function_bookings', 'site_slug')->ignore($f->id)],
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192', 'reply_by' => 'nullable|date', 'reply_text' => 'nullable|string|max:2000',
            'theme' => 'nullable|in:' . implode(',', array_keys(\App\Support\WeddingPlan::THEMES)), 'font' => 'nullable|in:serif,sans', 'page' => 'nullable|in:welcome,reply,contact'],
            ['slug.regex' => 'Use lower-case letters, numbers and hyphens for the web address, e.g. sam-and-alex.', 'slug.unique' => 'That web address is taken. Try adding the year, e.g. sam-and-alex-2027.', 'photo.mimes' => 'The photo must be a JPG, PNG or WebP.']);
        $p = \App\Support\WeddingPlan::planner($f);
        $site = (array) ($p['site'] ?? []);
        if ($request->hasFile('photo')) {
            if (! empty($site['photo'])) { \Illuminate\Support\Facades\Storage::disk('public')->delete($site['photo']); }
            $site['photo'] = $request->file('photo')->store('weddings/' . $f->id, 'public');
        } elseif ($request->boolean('remove_photo') && ! empty($site['photo'])) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($site['photo']);
            unset($site['photo']);
        }
        $site = array_merge($site, ['title' => strip_tags($d['title']), 'names' => strip_tags($d['names']), 'text' => strip_tags((string) ($d['text'] ?? '')), 'contact' => strip_tags((string) ($d['contact'] ?? '')),
            'published' => $request->has('publish') ? $request->input('publish') === '1' : ($request->has('published') ? $request->boolean('published') : ! empty($site['published'])), 'replies' => $request->boolean('replies'), 'reply_by' => $d['reply_by'] ?? null,
            'reply_text' => strip_tags((string) ($d['reply_text'] ?? '')), 'theme' => $d['theme'] ?? ($site['theme'] ?? 'coast'), 'font' => $d['font'] ?? ($site['font'] ?? 'serif')]);
        $p['site'] = $site;
        $f->update(['planner' => $p, 'site_slug' => $d['slug']]);
        return redirect()->to(route('public.proposal', [$restaurant, $f->token, 'tab' => 'website', 'page' => $d['page'] ?? 'welcome']))->with('ok', $site['published'] ? 'Saved. Your website is live.' : 'Saved. Only you can see it until you publish it.');
    }

    /** Downloads: the guest list, checklist or budget as a spreadsheet (CSV). */
    public function download(Restaurant $restaurant, string $token, string $what)
    {
        $f = $this->find($restaurant, $token);
        abort_unless($f->accepted_at, 404);
        if ($what === 'guests') {
            return \App\Support\GuestList::csv($f);
        }
        abort_unless(in_array($what, ['checklist', 'budget'], true), 404);
        $rows = $what === 'checklist'
            ? array_merge([['Task', 'Month', 'Done']], array_map(fn ($t) => [$t['text'], \Carbon\CarbonImmutable::parse($t['month'] . '-01')->format('F Y'), $t['done'] ? 'Yes' : 'No'], \App\Support\WeddingPlan::checklist($f)))
            : array_merge([['Group', 'Category', 'Supplier or item', 'Cost', 'Paid', 'Left to pay']], array_map(fn ($l) => [\App\Support\WeddingPlan::GROUPS[$l['group']][0], \App\Support\WeddingPlan::CATEGORIES[$l['cat']] ?? '', $l['name'],
                number_format($l['cost'] / 100, 2, '.', ''), number_format($l['paid'] / 100, 2, '.', ''), number_format(max(0, $l['cost'] - $l['paid']) / 100, 2, '.', '')], \App\Support\WeddingPlan::budget($f)['lines']));
        return response()->streamDownload(function () use ($rows) {
            $o = fopen('php://output', 'w');
            foreach ($rows as $r) { fputcsv($o, array_map(fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, $r), ',', '"', ''); }
            fclose($o);
        }, \Illuminate\Support\Str::slug($f->title) . '-' . $what . '.csv', ['Content-Type' => 'text/csv']);
    }

    /** The couple's checklist, budget, suppliers and messages to the venue. */
    public function planner(Request $request, Restaurant $restaurant, string $token, \App\Services\Inbox $inbox)
    {
        $f = $this->find($restaurant, $token);
        abort_unless($f->accepted_at, 422);
        // A demo copy (/demo/wedding): everything works, but no message reaches the venue.
        if ($f->status === 'demo' && $request->input('do') === 'message') {
            return $this->back($restaurant, $f, 'messages', 'This is a demo, so your message wasn’t sent. Couples’ messages arrive in your BookSuite inbox.');
        }
        $p = \App\Support\WeddingPlan::planner($f);
        $tab = 'checklist';
        switch ($request->input('do')) {
            case 'tick':
                $k = (string) $request->input('task');
                if (str_starts_with($k, 'own:')) {
                    $p['own'] = array_map(fn ($t) => ('own:' . ($t['id'] ?? '')) === $k ? ['done' => ! ($t['done'] ?? false)] + $t : $t, (array) $p['own']);
                } else {
                    abort_unless(in_array($k, array_column(\App\Support\WeddingPlan::TASKS, 0), true), 404);
                    $p['tasks'][$k] = empty($p['tasks'][$k]);
                }
                break;
            case 'task':
                $d = $request->validate(['text' => 'required|string|max:150', 'when' => 'required|in:' . implode(',', array_keys(\App\Support\WeddingPlan::WHEN))]);
                $p['own'][] = ['id' => \Illuminate\Support\Str::random(8), 'text' => strip_tags($d['text']), 'when' => (int) $d['when'], 'done' => false];
                $p['own'] = array_slice($p['own'], -80);
                break;
            case 'hide':
                abort_unless(in_array((string) $request->input('task'), array_column(\App\Support\WeddingPlan::TASKS, 0), true), 404);
                $p['hidden'] = array_values(array_unique(array_merge((array) $p['hidden'], [(string) $request->input('task')])));
                break;
            case 'unhide':
                $p['hidden'] = [];
                break;
            case 'untask':
                $p['own'] = array_values(array_filter((array) $p['own'], fn ($t) => ($t['id'] ?? '') !== $request->input('id')));
                break;
            case 'budget':
                $tab = 'budget';
                $d = $request->validate(['budget' => 'nullable|numeric|min:0|max:10000000']);
                $p['budget'] = isset($d['budget']) ? (int) round($d['budget'] * 100) : null;
                break;
            case 'supplier':
                $tab = $request->input('back') === 'budget' ? 'budget' : 'suppliers';
                $d = $request->validate(['id' => 'nullable|string|max:12', 'cat' => 'required|in:' . implode(',', array_keys(\App\Support\WeddingPlan::CATEGORIES)), 'name' => 'required|string|max:100',
                    'status' => 'required|in:' . implode(',', array_keys(\App\Support\WeddingPlan::STATUSES)), 'contact' => 'nullable|string|max:190', 'cost' => 'nullable|numeric|min:0|max:1000000',
                    'paid' => 'nullable|numeric|min:0|max:1000000', 'notes' => 'nullable|string|max:300']);
                $row = ['id' => ($d['id'] ?? null) ?: \Illuminate\Support\Str::random(8), 'cat' => $d['cat'], 'name' => strip_tags($d['name']), 'status' => $d['status'], 'contact' => strip_tags((string) ($d['contact'] ?? '')),
                    'cost' => (int) round(((float) ($d['cost'] ?? 0)) * 100), 'paid' => (int) round(((float) ($d['paid'] ?? 0)) * 100), 'notes' => strip_tags((string) ($d['notes'] ?? ''))];
                $list = collect((array) $p['suppliers'])->reject(fn ($s) => ($s['id'] ?? '') === $row['id']);
                $p['suppliers'] = $list->push($row)->values()->take(80)->all();
                break;
            case 'unsupplier':
                $tab = 'suppliers';
                $p['suppliers'] = array_values(array_filter((array) $p['suppliers'], fn ($s) => ($s['id'] ?? '') !== $request->input('id')));
                break;
            case 'message':
                $d = $request->validate(['body' => 'required|string|max:4000']);
                $c = \App\Models\Conversation::where('restaurant_id', $restaurant->id)->where('function_booking_id', $f->id)->latest('id')->first();
                if (! $c) {
                    $c = new \App\Models\Conversation(['channel' => 'portal', 'name' => $f->client_name, 'contact' => $f->email, 'ai_on' => false]);
                    $c->restaurant_id = $restaurant->id;
                    $c->token = \Illuminate\Support\Str::random(40);
                    $c->guest_id = $f->guest_id;
                    $c->function_booking_id = $f->id;
                    $c->save();
                }
                $inbox->fromGuest($c, $d['body']);
                return $this->back($restaurant, $f, 'messages', 'Sent. We’ll email you when ' . $restaurant->name . ' replies.');
            default:
                abort(400);
        }
        $f->update(['planner' => $p]);
        return $this->back($restaurant, $f, $tab, 'Saved.');
    }

    public function accept(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        abort_if(in_array($f->status, ['cancelled', 'completed'], true), 422);
        $d = $request->validate(['name' => 'required|string|max:120', 'agree' => 'accepted']);
        $this->fn->accept($f, $d['name']);
        return redirect()->route('public.proposal', [$restaurant, $token])->with('ok', 'Thank you, it’s booked. ' . ($f->fresh('payments')->payments->whereNull('paid_at')->count() ? 'You can pay below.' : ''));
    }

    public function pay(Restaurant $restaurant, string $token, int $payment)
    {
        $f = $this->find($restaurant, $token);
        abort_unless($f->accepted_at, 422);
        $p = $f->payments->firstWhere('id', $payment);
        abort_unless($p && ! $p->paid_at && $p->kind === 'scheduled', 404);
        if ($f->status === 'demo') {
            return $this->back($restaurant, $f, 'pay', 'This is a demo, so nothing was paid. Couples pay by card here, straight to your Stripe account.');
        }
        return redirect()->away($this->fn->checkout($p));
    }
}
