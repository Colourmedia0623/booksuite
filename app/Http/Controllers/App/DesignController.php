<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Design;
use App\Models\MenuPrint;
use App\Models\Restaurant;
use App\Models\Voucher;
use App\Support\DesignKit;
use App\Support\Wording;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Design: brand kit, templates for emails, booking page, vouchers, QR cards and posters, and message wording. */
class DesignController extends Controller
{
    private const EDITABLE = ['email', 'booking', 'voucher', 'qrcard'];

    public function index(Restaurant $restaurant)
    {
        return view('app.design.index', [
            'saved' => $restaurant->designs()->where('kind', '!=', 'poster')->get()->keyBy('kind'),
            'posters' => $restaurant->designs()->where('kind', 'poster')->orderBy('name')->get(),
            'prints' => MenuPrint::where('restaurant_id', $restaurant->id)->count(),
        ]);
    }

    // ---------- Brand kit ----------

    public function brand(Restaurant $restaurant)
    {
        return view('app.design.brand', ['s' => $restaurant->allSettings(), 'logo' => DesignKit::logoUrl($restaurant), 'photo' => DesignKit::photoUrl($restaurant)]);
    }

    public function saveBrand(Request $request, Restaurant $restaurant)
    {
        $hex = ['regex:/^#[0-9a-fA-F]{6}$/'];
        $d = $request->validate([
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:4096',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
            'remove_logo' => 'nullable|boolean',
            'remove_photo' => 'nullable|boolean',
            'hero_photos' => 'nullable|array|max:8', 'hero_photos.*' => 'file|mimes:jpg,jpeg,png,webp|max:8192',
            'hero_remove' => 'nullable|array', 'hero_remove.*' => 'string', 'hero_order' => 'nullable|array', 'hero_order.*' => 'string',
            'hero_video' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:40960',
            'remove_hero_video' => 'nullable|boolean',
            'hero_instagram' => 'nullable|string|max:300',
            'brand_colour' => array_merge(['required'], $hex),
            'w_text' => array_merge(['required'], $hex),
            'font_head' => 'required|in:' . implode(',', array_keys(MenuPrint::FONTS)),
            'font_body' => 'required|in:' . implode(',', array_keys(MenuPrint::FONTS)),
        ], ['logo.mimes' => 'The logo must be a PNG, JPG or WebP image.', 'photo.mimes' => 'The photo must be a JPG, PNG or WebP image.', 'hero_photos.*.mimes' => 'Slideshow photos must be JPG, PNG or WebP images.', 'hero_photos.*.max' => 'Each slideshow photo must be under 8MB.', 'hero_video.mimetypes' => 'The video must be an MP4, WebM or MOV file.', 'hero_video.max' => 'The video must be under 40MB.', 'hero_photos.max' => 'Add up to 8 slideshow photos.']);
        $ig = \App\Support\InstagramPost::normalise($d['hero_instagram'] ?? null);
        if (trim((string) ($d['hero_instagram'] ?? '')) !== '' && ! $ig) {
            return back()->withErrors(['hero_instagram' => __('That doesn’t look like a link to an Instagram post. Open the post, choose Copy link, and paste it here.')])->withInput();
        }
        $s = $restaurant->settings ?? [];
        foreach (['logo', 'photo'] as $k) {
            if ($request->boolean('remove_' . $k) && ! empty($s[$k])) {
                Storage::disk('public')->delete($s[$k]);
                $s[$k] = '';
            }
            if ($request->hasFile($k)) {
                if (! empty($s[$k])) {
                    Storage::disk('public')->delete($s[$k]);
                }
                $s[$k] = $request->file($k)->store('brand/' . $restaurant->id, 'public');
            }
        }
        // Big photo panel on Modern booking and takeaway pages: a slideshow and/or a looping video.
        $hero = array_values(array_filter((array) ($s['hero_photos'] ?? [])));
        // The order the photos were dragged into (only photos the venue already has).
        $order = array_values(array_filter((array) ($d['hero_order'] ?? []), fn ($p) => in_array($p, $hero, true)));
        if ($order) { $hero = array_values(array_unique(array_merge($order, $hero))); }
        foreach ((array) ($d['hero_remove'] ?? []) as $p) {
            if (in_array($p, $hero, true)) { Storage::disk('public')->delete($p); $hero = array_values(array_diff($hero, [$p])); }
        }
        foreach ((array) $request->file('hero_photos', []) as $f) {
            if (count($hero) < 8) { $hero[] = $f->store('brand/' . $restaurant->id . '/hero', 'public'); }
        }
        $s['hero_photos'] = $hero;
        if ($request->boolean('remove_hero_video') && ! empty($s['hero_video'])) { Storage::disk('public')->delete($s['hero_video']); $s['hero_video'] = ''; }
        if ($request->hasFile('hero_video')) {
            if (! empty($s['hero_video'])) { Storage::disk('public')->delete($s['hero_video']); }
            $s['hero_video'] = $request->file('hero_video')->store('brand/' . $restaurant->id . '/hero', 'public');
        }
        $s['hero_instagram'] = (string) $ig;
        $s['w_text'] = $d['w_text'];
        $s['font_head'] = $d['font_head'];
        $s['font_body'] = $d['font_body'];
        $restaurant->settings = $s;
        $restaurant->brand_colour = $d['brand_colour'];
        $restaurant->save();
        return back()->with('ok', 'Brand kit saved. Designs using your colour have been updated.');
    }

    // ---------- Template editor ----------

    private function own(Restaurant $r, ?Design $d): void
    {
        abort_if($d && ($d->restaurant_id !== $r->id || $d->kind !== 'poster'), 404);
    }

    private function model(Restaurant $r, string $kind, ?Design $d): ?Design
    {
        abort_unless(isset(DesignKit::KINDS[$kind]), 404);
        if ($kind === 'poster') {
            $this->own($r, $d);
            return $d;
        }
        return $r->designs()->where('kind', $kind)->first();
    }

    public function edit(Restaurant $restaurant, string $kind)
    {
        abort_unless(in_array($kind, self::EDITABLE, true), 404);
        return $this->editor($restaurant, $kind, $this->model($restaurant, $kind, null));
    }

    public function editPoster(Restaurant $restaurant, Design $design)
    {
        return $this->editor($restaurant, 'poster', $this->model($restaurant, 'poster', $design));
    }

    private function editor(Restaurant $r, string $kind, ?Design $d)
    {
        $D = DesignKit::resolve($r, $kind, $d);
        $starts = [];
        foreach (DesignKit::TEMPLATES[$kind] as $key => $t) {
            $starts[$key] = ['style' => DesignKit::templateStyle($r, $kind, $key), 'blocks' => DesignKit::templateBlocks($kind, $key)];
        }
        if ($kind === 'poster' || $kind === 'qrcard') {
            foreach ($starts as $key => $st) {
                $starts[$key]['blocks'] = $this->purposeWords($kind, $st['blocks'], $st['style']['purpose'] ?? 'book');
            }
        }
        return view('app.design.edit', [
            'kind' => $kind, 'design' => $d, 'D' => $D, 'starts' => $starts,
            'brand' => ['accent' => DesignKit::brand($r), 'head' => $r->setting('font_head') ?: 'jakarta', 'body' => $r->setting('font_body') ?: 'jakarta'],
        ]);
    }

    /** Fill empty headline/CTA/text blocks with words that suit what the poster or card is for. */
    private function purposeWords(string $kind, array $blocks, string $purpose): array
    {
        [$cta, $headline, $text] = DesignKit::PURPOSE_WORDS[$purpose] ?? DesignKit::PURPOSE_WORDS['book'];
        foreach ($blocks as &$b) {
            if ($b['type'] === 'cta' && trim((string) $b['text']) === '') { $b['text'] = $cta; }
            if ($b['type'] === 'headline' && trim((string) $b['text']) === '') { $b['text'] = $headline; }
            if ($b['type'] === 'text' && trim((string) $b['text']) === '') { $b['text'] = $text; }
        }
        return $blocks;
    }

    /** The editor's form → a resolved design. */
    private function fromRequest(Request $request, Restaurant $r, string $kind): array
    {
        $template = (string) $request->input('template');
        if (! isset(DesignKit::TEMPLATES[$kind][$template])) {
            $template = DesignKit::defaultTemplate($kind);
        }
        $style = DesignKit::normaliseStyle($r, $kind, $template, (array) $request->input('style', []));
        $blocks = json_decode((string) $request->input('blocks'), true);
        $blocks = DesignKit::normaliseBlocks($kind, is_array($blocks) ? $blocks : DesignKit::templateBlocks($kind, $template));
        return DesignKit::finish($r, $kind, $template, $style, $blocks);
    }

    public function save(Request $request, Restaurant $restaurant, string $kind)
    {
        abort_unless(in_array($kind, self::EDITABLE, true), 404);
        return $this->store($request, $restaurant, $kind, $this->model($restaurant, $kind, null));
    }

    public function savePoster(Request $request, Restaurant $restaurant, Design $design)
    {
        return $this->store($request, $restaurant, 'poster', $this->model($restaurant, 'poster', $design));
    }

    private function store(Request $request, Restaurant $r, string $kind, ?Design $d)
    {
        $request->validate(['blocks' => 'required|string|max:20000', 'name' => 'nullable|string|max:80']);
        if ($request->boolean('reset')) {
            if ($kind === 'poster') {
                $d->update(['style' => ['purpose' => $d->style['purpose'] ?? 'book', 'paper' => $d->style['paper'] ?? 'A4'], 'blocks' => null]);
            } else {
                $d?->delete();
            }
            return back()->with('ok', 'Back to the starting template.');
        }
        $D = $this->fromRequest($request, $r, $kind);
        $d ??= new Design(['kind' => $kind]);
        $d->restaurant_id = $r->id;
        $d->fill(['template' => $D['template'], 'style' => array_intersect_key($D['style'], array_flip(['layout', 'bg', 'panel', 'ink', 'accent', 'head', 'body', 'radius', 'purpose', 'paper', 'size'])), 'blocks' => $D['blocks']]);
        if ($kind === 'poster') {
            $d->name = trim((string) $request->input('name')) ?: ($d->name ?: 'Poster');
        }
        $d->save();
        if ($kind === 'booking') {
            // The booking colours are the restaurant's widget colours too.
            $r->brand_colour = $D['style']['accent'];
            $r->settings = array_merge($r->settings ?? [], ['w_text' => $D['style']['ink']]);
            $r->save();
        }
        return back()->with('ok', DesignKit::KINDS[$kind]['name'] . ' design saved.');
    }

    public function preview(Request $request, Restaurant $restaurant, string $kind)
    {
        abort_unless(in_array($kind, self::EDITABLE, true), 404);
        return $this->render($request, $restaurant, $kind, $this->fromRequest($request, $restaurant, $kind), true);
    }

    public function previewPoster(Request $request, Restaurant $restaurant, Design $design)
    {
        $this->model($restaurant, 'poster', $design);
        return $this->render($request, $restaurant, 'poster', $this->fromRequest($request, $restaurant, 'poster'), true);
    }

    public function print(Request $request, Restaurant $restaurant, string $kind)
    {
        abort_unless(in_array($kind, ['voucher', 'qrcard'], true), 404);
        return $this->render($request, $restaurant, $kind, DesignKit::resolve($restaurant, $kind), false);
    }

    public function printPoster(Request $request, Restaurant $restaurant, Design $design)
    {
        $this->model($restaurant, 'poster', $design);
        return $this->render($request, $restaurant, 'poster', DesignKit::resolve($restaurant, 'poster', $design), false, $design);
    }

    private function render(Request $request, Restaurant $r, string $kind, array $D, bool $preview, ?Design $poster = null)
    {
        app()->instance('design.preview.' . $kind, $D);
        try {
            $html = $this->html($request, $r, $kind, $D, $preview);
        } finally {
            app()->forgetInstance('design.preview.' . $kind);
        }
        return response($html)->header('X-Frame-Options', 'SAMEORIGIN');
    }

    private function html(Request $request, Restaurant $r, string $kind, array $D, bool $preview): string
    {
        return match ($kind) {
            'email' => $this->emailSample($r, (string) $request->input('sample', 'confirmed')),
            'booking' => view('public.book', [
                'r' => $r, 'live' => $r->isLive(), 'embed' => (bool) $request->input('embed'),
                'minDate' => $r->wallNow()->format('Y-m-d'), 'maxDate' => $r->wallNow()->addDays((int) $r->setting('days_ahead'))->format('Y-m-d'), 'maxParty' => (int) $r->setting('max_party'),
            ])->render(),
            'voucher' => view('public.voucher', ['r' => $r, 'v' => $this->sampleVoucher($r), 'sample' => true])->render(),
            'qrcard' => view('app.design.print-qrcards', ['r' => $r, 'D' => $D, 'tables' => $preview ? $r->tables()->orderBy('sort')->take(4)->get() : $r->tables()->orderBy('sort')->get(), 'preview' => $preview])->render(),
            'poster' => view('app.design.print-poster', ['r' => $r, 'D' => $D, 'preview' => $preview])->render(),
        };
    }

    private function sampleBooking(Restaurant $r): Booking
    {
        $b = new Booking();
        $b->forceFill(['starts_at' => $r->wallNow()->addDays(3)->setTime(19, 30), 'ends_at' => $r->wallNow()->addDays(3)->setTime(21, 0), 'party' => 4, 'name' => 'Alex Morgan', 'status' => 'confirmed', 'token' => 'sample']);
        $b->restaurant_id = $r->id;
        $b->setRelation('restaurant', $r);
        return $b;
    }

    private function sampleVoucher(Restaurant $r): Voucher
    {
        $v = new Voucher();
        $v->forceFill(['code' => 'GIFT-7K2P-9QXA', 'token' => 'sample', 'value_pence' => 5000, 'balance_pence' => 5000, 'status' => 'active', 'buyer_name' => 'Sam', 'recipient_name' => 'Jo', 'message' => 'Happy birthday! Enjoy a night out on us.', 'expires_on' => now()->addYear()]);
        $v->restaurant_id = $r->id;
        $v->setRelation('restaurant', $r);
        return $v;
    }

    private function emailSample(Restaurant $r, string $key): string
    {
        $b = $this->sampleBooking($r);
        if ($key === 'voucher_gift') {
            return view('mail.voucher', ['v' => $this->sampleVoucher($r), 'r' => $r, 'kind' => 'gift'])->render();
        }
        if (($key = isset(Wording::EMAILS[$key]) && Wording::EMAILS[$key]['fills'] === 'booking' ? $key : 'confirmed') === 'preorder') {
            $key = 'confirmed';
        }
        return view('mail.diner', ['b' => $b, 'r' => $r, 'kind' => $key])->render();
    }

    // ---------- Posters ----------

    public function storePoster(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['purpose' => 'required|in:' . implode(',', array_keys(DesignKit::PURPOSES['poster'])), 'template' => 'nullable|string']);
        $template = isset(DesignKit::TEMPLATES['poster'][$d['template'] ?? '']) ? $d['template'] : 'photo';
        $style = DesignKit::templateStyle($restaurant, 'poster', $template);
        $style['purpose'] = $d['purpose'];
        $p = new Design(['kind' => 'poster', 'name' => DesignKit::PURPOSES['poster'][$d['purpose']] . ' poster', 'template' => $template,
            'style' => array_intersect_key($style, array_flip(['layout', 'bg', 'panel', 'ink', 'accent', 'head', 'body', 'radius', 'purpose', 'paper'])),
            'blocks' => $this->purposeWords('poster', DesignKit::templateBlocks('poster', $template), $d['purpose'])]);
        $p->restaurant_id = $restaurant->id;
        $p->save();
        return redirect()->route('app.design.poster', [$restaurant, $p]);
    }

    public function copyPoster(Restaurant $restaurant, Design $design)
    {
        $this->model($restaurant, 'poster', $design);
        $c = $design->replicate();
        $c->name = mb_substr('Copy of ' . $design->name, 0, 80);
        $c->save();
        return redirect()->route('app.design.poster', [$restaurant, $c])->with('ok', 'Copied.');
    }

    public function deletePoster(Restaurant $restaurant, Design $design)
    {
        $this->model($restaurant, 'poster', $design);
        $design->delete();
        return redirect()->route('app.design', $restaurant)->with('ok', 'Poster deleted.');
    }

    // ---------- Emails & texts ----------

    public function messages(Restaurant $restaurant)
    {
        $b = $this->sampleBooking($restaurant);
        $sample = Wording::bookingVars($b) + ['link' => $b->manageUrl(), 'reply' => config('booksuite.sms_two_way') ? 'Reply Y to confirm or C to cancel.' : 'Confirm or cancel: ' . $b->manageUrl() . '?confirm=1',
            'number' => 42, 'from' => 'Sam', 'value' => \App\Support\Region::money(5000, $restaurant)];
        return view('app.design.messages', ['wording' => (array) ($restaurant->setting('wording') ?? []), 'smsWording' => (array) ($restaurant->setting('sms_wording') ?? []), 'sample' => $sample]);
    }

    public function saveMessages(Request $request, Restaurant $restaurant)
    {
        $request->validate(['email' => 'array', 'email.*.subject' => 'nullable|string|max:150', 'email.*.heading' => 'nullable|string|max:200', 'email.*.text' => 'nullable|string|max:1500', 'sms' => 'array', 'sms.*' => 'nullable|string|max:480']);
        $wording = [];
        foreach (Wording::EMAILS as $key => $def) {
            $in = (array) $request->input("email.$key", []);
            $row = [];
            foreach (['subject', 'heading'] as $part) {
                $v = trim(strip_tags((string) ($in[$part] ?? '')));
                if ($v !== '' && $v !== $def[$part]) { $row[$part] = $v; }
            }
            $t = trim(strip_tags((string) ($in['text'] ?? '')));
            if ($t !== $def['text']) { $row['text'] = $t; }
            if ($row) { $wording[$key] = $row; }
        }
        $sms = [];
        foreach (Wording::SMS as $key => $def) {
            $v = trim(strip_tags((string) $request->input("sms.$key", '')));
            if ($v === '' || $v === $def['text']) { continue; }
            foreach ($def['need'] as $need) {
                if (! str_contains($v, '{' . $need . '}')) {
                    return back()->withErrors(['sms' => 'The “' . $def['label'] . '” text needs {' . $need . '} in it, so guests get the ' . ($need === 'link' ? 'link' : 'reply instructions') . '.'])->withInput();
                }
            }
            $sms[$key] = $v;
        }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['wording' => $wording, 'sms_wording' => $sms]);
        $restaurant->save();
        return back()->with('ok', 'Emails and texts saved.');
    }

    /** Send one email to the signed-in user, with sample details, to see it for real. */
    public function testEmail(Request $request, Restaurant $restaurant)
    {
        $key = (string) $request->input('key');
        abort_unless(isset(Wording::EMAILS[$key]), 404);
        $html = $this->emailSample($restaurant, $key);
        $subject = '[Test] ' . Wording::email($restaurant, $key, Wording::bookingVars($this->sampleBooking($restaurant)) + ['number' => 42, 'from' => 'Sam', 'value' => \App\Support\Region::money(5000, $restaurant)])['subject'];
        try {
            \Illuminate\Support\Facades\Mail::html($html, fn ($m) => $m->to($request->user()->email)->subject($subject));
        } catch (\Throwable $e) {
            return back()->withErrors(['sms' => 'Couldn’t send the test email just now.']);
        }
        return back()->with('ok', 'Test sent to ' . $request->user()->email . '.');
    }
}
