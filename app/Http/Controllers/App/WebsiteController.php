<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\SiteBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** The Website module: build the venue's website from a template and sections, then publish it. */
class WebsiteController extends Controller
{
    /** Names a venue can't have as its BookSuite address. */
    public const RESERVED_SUBDOMAINS = ['www', 'app', 'api', 'admin', 'mail', 'email', 'smtp', 'ftp', 'booksuite', 'staging', 'dev', 'test', 'static', 'assets', 'cdn', 'help', 'support', 'status', 'blog', 'shop', 'm', 'venues', 'sites', 'site'];

    public function index(Restaurant $restaurant)
    {
        $r = $restaurant;
        return view('app.website.index', [
            'restaurant' => $r,
            'draft' => SiteBuilder::draft($r),
            'library' => SiteBuilder::library($r),
            'videos' => array_map(fn ($v) => $v + ['url' => Storage::disk('public')->url($v['video']), 'posterUrl' => ! empty($v['poster']) ? Storage::disk('public')->url($v['poster']) : null], SiteBuilder::videos($r)),
            'types' => SiteBuilder::sectionTypes($r),
            'live' => SiteBuilder::live($r) !== null,
            'publishedAt' => $r->setting('site_published_at'),
            'address' => $r->ownAddress(),
            'suggest' => $r->setting('subdomain') ? null : self::suggestSubdomain($r),
            'domain' => (string) $r->setting('site_domain'),
            'domainOk' => (bool) $r->setting('site_domain_ok'),
            'domainSecure' => SiteBuilder::secure((string) $r->setting('site_domain')),
            'addressSecure' => $r->ownAddress() ? SiteBuilder::secure((string) parse_url($r->ownAddress(), PHP_URL_HOST)) : false,
            'ips' => SiteBuilder::serverIps(),
        ]);
    }

    /** Saves the draft (from the editor, as JSON). */
    public function save(Request $request, Restaurant $restaurant)
    {
        $site = $this->incoming($request, $restaurant);
        $this->put($restaurant, ['site_draft' => $site]);
        return response()->json(['ok' => true, 'site' => $site, 'saved' => now()->format('H:i')]);
    }

    /** A template's full home page layout, for the editor to put in place of the home page's sections. */
    public function layout(Request $request, Restaurant $restaurant)
    {
        $tpl = (string) $request->input('template');
        abort_unless(isset(SiteBuilder::TEMPLATES[$tpl]), 422);
        $draft = SiteBuilder::draft($restaurant);
        $draft['pages'][0]['sections'] = SiteBuilder::layout($restaurant, $tpl);
        return response()->json(['sections' => SiteBuilder::normalise($restaurant, $draft)['pages'][0]['sections']]);
    }

    /** The editor's live preview: the draft as it stands, not saved. */
    public function preview(Request $request, Restaurant $restaurant)
    {
        $site = $this->incoming($request, $restaurant);
        $slug = (string) $request->input('page', '');
        $page = SiteBuilder::page($site, $slug) ?? $site['pages'][0];
        return response()->view('site.venue', ['r' => $restaurant, 'site' => $site, 'page' => $page, 'preview' => true])
            ->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }

    public function publish(Request $request, Restaurant $restaurant)
    {
        $r = $restaurant;
        $site = $request->filled('site') ? $this->incoming($request, $r) : SiteBuilder::draft($r);
        $set = ['site_draft' => $site, 'site_live' => $site, 'site_on' => true, 'site_published_at' => now()->toIso8601String()];
        // A website needs an address: give it one from the venue's name if it has none yet.
        if (! $r->setting('subdomain') && ($sub = self::suggestSubdomain($r))) {
            $set['subdomain'] = $sub;
        }
        $this->put($r, $set);
        $msg = __('Your website is live at :v1.', ['v1' => SiteBuilder::address($r->fresh()) ?: route('public.site', $r)]);
        return $request->wantsJson() ? response()->json(['ok' => true, 'message' => $msg, 'site' => $site]) : back()->with('ok', $msg);
    }

    public function unpublish(Restaurant $restaurant)
    {
        $this->put($restaurant, ['site_on' => false]);
        return back()->with('wb_tab', 'address')->with('ok', __('Your website is offline. Your address shows your booking page again.'));
    }

    /** A photo for the website: kept with the venue's other website photos. */
    public function photo(Request $request, Restaurant $restaurant)
    {
        $request->validate(['photo' => 'required|file|mimes:jpg,jpeg,png,webp|max:8192'],
            ['photo.mimes' => __('Photos must be JPG, PNG or WebP images.'), 'photo.max' => __('Each photo must be 8MB or smaller.')]);
        $pics = array_values(array_filter((array) $restaurant->setting('site_photos')));
        if (count($pics) >= 80) {
            return response()->json(['message' => __('You have 80 website photos. Remove one to add another.')], 422);
        }
        $path = $request->file('photo')->store('site/' . $restaurant->id, 'public');
        $pics[] = $path;
        $this->put($restaurant, ['site_photos' => $pics]);
        return response()->json(['path' => $path, 'url' => Storage::disk('public')->url($path)]);
    }

    /**
     * A film to play behind a section. The editor makes it small in the browser first (up to 20 seconds, no sound),
     * and sends a still from it to show while it loads.
     */
    public function video(Request $request, Restaurant $restaurant)
    {
        $request->validate(['video' => 'required|file|mimetypes:video/mp4,video/webm,video/quicktime|max:40960', 'poster' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096'],
            ['video.mimetypes' => __('Films must be MP4, WebM or MOV.'), 'video.max' => __('That film is too big. Try a shorter clip.')]);
        $list = SiteBuilder::videos($restaurant);
        if (count($list) >= 12) {
            return response()->json(['message' => __('You have 12 website films. Remove one to add another.')], 422);
        }
        $ext = match ($request->file('video')->getMimeType()) { 'video/webm' => 'webm', 'video/quicktime' => 'mov', default => 'mp4' };
        $path = $request->file('video')->storeAs('site/' . $restaurant->id, 'film-' . \Illuminate\Support\Str::random(12) . '.' . $ext, 'public');
        $poster = $request->hasFile('poster') ? $request->file('poster')->store('site/' . $restaurant->id, 'public') : null;
        array_unshift($list, ['video' => $path, 'poster' => $poster, 'name' => mb_substr((string) $request->input('name'), 0, 80)]);
        $this->put($restaurant, ['site_videos' => $list]);
        return response()->json(['video' => $path, 'poster' => $poster, 'url' => Storage::disk('public')->url($path), 'posterUrl' => $poster ? Storage::disk('public')->url($poster) : null, 'name' => $list[0]['name']]);
    }

    /** Takes a website film away (not while the published website shows it). */
    public function removeVideo(Request $request, Restaurant $restaurant)
    {
        $path = (string) $request->input('path');
        $list = SiteBuilder::videos($restaurant);
        $v = collect($list)->firstWhere('video', $path);
        abort_unless($v, 404);
        if (str_contains(json_encode($restaurant->setting('site_live') ?? []), json_encode($path))) {
            return response()->json(['message' => __('That film is on your published website. Take it out of the page and publish first.')], 422);
        }
        Storage::disk('public')->delete(array_filter([$v['video'], $v['poster'] ?? null]));
        $this->put($restaurant, ['site_videos' => array_values(array_filter($list, fn ($x) => $x['video'] !== $path))]);
        return response()->json(['ok' => true]);
    }

    /** Takes a website photo away, from the library and from any section using it. */
    public function removePhoto(Request $request, Restaurant $restaurant)
    {
        $path = (string) $request->input('path');
        $pics = array_values(array_filter((array) $restaurant->setting('site_photos')));
        abort_unless(in_array($path, $pics, true), 404);
        $inLive = str_contains(json_encode($restaurant->setting('site_live') ?? []), json_encode($path));
        if ($inLive) {
            return response()->json(['message' => __('That photo is on your published website. Take it out of the page and publish first.')], 422);
        }
        Storage::disk('public')->delete($path);
        $this->put($restaurant, ['site_photos' => array_values(array_diff($pics, [$path]))]);
        return response()->json(['ok' => true]);
    }

    /** The venue's BookSuite address: name.booksuite.net. */
    public function address(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['subdomain' => ['required', 'string', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/', 'not_in:' . implode(',', self::RESERVED_SUBDOMAINS)]],
            ['subdomain.regex' => __('Use lower-case letters, numbers and hyphens (not at the start or end).'), 'subdomain.not_in' => __('That name is kept for BookSuite. Please choose another.')]);
        $sub = strtolower(trim($d['subdomain']));
        if (Restaurant::where('id', '!=', $restaurant->id)->where('settings->subdomain', $sub)->exists()) {
            return back()->withInput()->withErrors(['subdomain' => __('Another venue already has that address.')]);
        }
        $this->put($restaurant, ['subdomain' => $sub]);
        return back()->with('wb_tab', 'address')->with('ok', __('Your address is now :v1.', ['v1' => $restaurant->fresh()->ownAddress()]));
    }

    /** The venue's own domain, e.g. www.example.co.uk, then a check that its DNS points here. */
    public function domain(Request $request, Restaurant $restaurant)
    {
        $domain = SiteBuilder::cleanDomain((string) $request->input('domain'));
        if (! SiteBuilder::validDomain($domain)) {
            return back()->withInput()->withErrors(['domain' => __('Enter a domain you own, like www.yourvenue.co.uk.')]);
        }
        if (Restaurant::where('id', '!=', $restaurant->id)->whereIn('settings->site_domain', [$domain, preg_replace('/^www\./', '', $domain), 'www.' . preg_replace('/^www\./', '', $domain)])->exists()) {
            return back()->withInput()->withErrors(['domain' => __('That domain is already connected to another BookSuite venue.')]);
        }
        $this->put($restaurant, ['site_domain' => $domain, 'site_domain_ok' => false, 'site_domain_at' => null]);
        return $this->check($restaurant, __('Domain saved.'));
    }

    public function checkDomain(Restaurant $restaurant)
    {
        return $this->check($restaurant, '');
    }

    public function removeDomain(Restaurant $restaurant)
    {
        $this->put($restaurant, ['site_domain' => '', 'site_domain_ok' => false, 'site_domain_at' => null]);
        return back()->with('wb_tab', 'address')->with('ok', __('Your domain is disconnected. Your website stays at your BookSuite address.'));
    }

    private function check(Restaurant $r, string $prefix)
    {
        $domain = (string) $r->setting('site_domain');
        if ($domain === '') {
            return back();
        }
        [$ok, $found] = SiteBuilder::checkDns($domain);
        $this->put($r, ['site_domain_ok' => $ok, 'site_domain_at' => $ok ? now()->toIso8601String() : null]);
        if ($ok) {
            return back()->with('wb_tab', 'address')->with('ok', trim($prefix . ' ' . __(':v1 points to BookSuite. Next we add its secure certificate, usually within 10 minutes. Your BookSuite address keeps working meanwhile.', ['v1' => $domain])));
        }
        return back()->with('wb_tab', 'address')->with('ok', trim($prefix . ' ' . ($found
            ? __(':v1 points to :v2, not to BookSuite yet. Change the record at your domain company, then check again. Changes can take a few hours.', ['v1' => $domain, 'v2' => implode(', ', $found)])
            : __('We can’t find :v1 yet. Add the record at your domain company, then check again. Changes can take a few hours.', ['v1' => $domain]))));
    }

    private function incoming(Request $request, Restaurant $r): array
    {
        $raw = $request->input('site');
        $data = is_string($raw) ? json_decode($raw, true) : $raw;
        abort_unless(is_array($data) && strlen(json_encode($data)) < 400000, 422, 'The website couldn’t be read.');
        return SiteBuilder::normalise($r, $data);
    }

    private function put(Restaurant $r, array $set): void
    {
        $r->settings = array_merge($r->settings ?? [], $set);
        $r->save();
    }

    /** A free BookSuite address from the venue's name. */
    public static function suggestSubdomain(Restaurant $r): ?string
    {
        $base = trim(substr(preg_replace('/[^a-z0-9]+/', '', strtolower(\Illuminate\Support\Str::ascii($r->name))), 0, 30), '-') ?: $r->slug;
        $base = substr(preg_replace('/[^a-z0-9-]/', '', $base), 0, 30);
        if (strlen($base) < 2) {
            return null;
        }
        foreach (['', '2', '3', '4', '5'] as $n) {
            $try = $base . $n;
            if (! in_array($try, self::RESERVED_SUBDOMAINS, true) && ! Restaurant::where('id', '!=', $r->id)->where('settings->subdomain', $try)->exists()) {
                return $try;
            }
        }
        return null;
    }
}
