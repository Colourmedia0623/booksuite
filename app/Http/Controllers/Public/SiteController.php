<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** The marketing website at booksuite.co.uk. */
class SiteController extends Controller
{
    public const PAGES = ['guests', 'operations', 'growth', 'features', 'who-its-for', 'green-dining-guide', 'about', 'help', 'integrations', 'contact', 'privacy', 'terms', 'cookies', 'dpa'];

    public const FAQS = [
        ['Is there a fee for each booking?', 'No. You pay one monthly or yearly price and that’s it, however many bookings or covers you take.'],
        ['How long is the free trial?', 'Thirty days with every feature switched on. You don’t need a card to start, and nothing is charged unless you choose a plan.'],
        ['Can I put the booking form on my own website?', 'Yes. Copy one line from Settings → Website widget into WordPress, Squarespace, Wix or any website builder. You also get your own booking page link to share on Instagram, Google and in emails.'],
        ['Do I need any special hardware?', 'No. BookSuite runs in a web browser on a laptop, tablet or phone. Many restaurants keep a tablet at the host stand with the floor plan open.'],
        ['How do deposits work?', 'You connect your own Stripe account and choose a deposit per person and the party size it starts at. Guests pay when they book, the money goes to you, and refunds happen automatically if they cancel inside your window.'],
        ['Who owns the guest data?', 'You do. BookSuite stores and processes it on your behalf under a data processing agreement, never sells it, and you can export your guest list at any time.'],
        ['Can I cancel?', 'Yes, at any time from Plan & billing. Your plan runs to the end of the period you’ve paid for. There’s no long contract.'],
        ['Can tables be joined for big groups?', 'Yes. Tell BookSuite which tables can be pushed together and the party sizes they suit. When no single table fits, it uses the smallest free set.'],
        ['What happens when we’re fully booked?', 'Guests can join a waitlist for the time they want. If someone cancels, BookSuite emails and texts the people waiting so the table is filled again.'],
        ['Can my staff have their own logins?', 'Yes. Invite staff and managers by email. Staff can run the diary; managers can also change tables, hours and settings.'],
        ['Do you take bookings from the Green Dining Guide?', 'Yes. Restaurants listed on the Green Dining Guide can show the BookSuite booking form on their listing, and those bookings land straight in their diary.'],
        ['Where is my data stored?', 'On servers in London (Amazon Web Services, eu-west-2), backed up every night to encrypted storage in the same region.'],
    ];

    public function home() { return view('public.home', ['plans' => config('booksuite.plans')]); }
    /** Live demos: every module, opened on a demo business's own customer pages. */
    public function demos() { return view('public.site.demos', ['demos' => \App\Support\PublicPages::siteDemos()]); }

    public function pricing() { return view('public.pricing', ['plans' => config('booksuite.plans')]); }

    public function page(Request $request)
    {
        $page = $request->path();
        abort_unless(in_array($page, self::PAGES, true), 404);
        return view('public.site.' . $page, ['plans' => config('booksuite.plans'), 'co' => config('booksuite.company')]);
    }

    public function module(string $module)
    {
        $m = \App\Support\SiteModules::module($module);
        abort_unless($m, 404);
        return view('public.site.module', ['m' => $m]);
    }

    public function sector(string $sector)
    {
        $x = \App\Support\SiteModules::sector($sector);
        abort_unless($x, 404);
        return view('public.site.sector', ['x' => $x]);
    }

    public function marketing() { return view('public.site.marketing'); }

    /** Website templates, each with a live demo. */
    public function templates()
    {
        $list = collect(\App\Support\SiteBuilder::TEMPLATES)->filter(fn ($t, $k) => \App\Http\Controllers\Public\VenueSiteController::demoVenue($k));
        return view('public.site.templates', ['templates' => $list]);
    }

    public function feature(string $feature)
    {
        $f = \App\Support\Features::get($feature);
        abort_unless($f, 404);
        return view('public.site.feature', ['f' => $f]);
    }

    public function contact(Request $request)
    {
        if ($request->filled('website')) { // Honeypot.
            return redirect('/contact')->with('ok', 'Thanks, we’ll be in touch.');
        }
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'restaurant' => 'nullable|string|max:160',
            'phone' => 'nullable|string|max:40',
            'topic' => 'required|in:demo,sales,setup,switching,support,partnership,other',
            'message' => 'required|string|max:4000',
        ]);
        $to = config('booksuite.company.email');
        try {
            Mail::raw(
                "From: {$d['name']} <{$d['email']}>\nBusiness: " . ($d['restaurant'] ?? '-') . "\nPhone: " . ($d['phone'] ?? '-') . "\nAbout: {$d['topic']}\n\n{$d['message']}",
                fn ($m) => $m->to($to)->replyTo($d['email'], $d['name'])->subject('BookSuite enquiry: ' . $d['topic'] . ' from ' . $d['name'])
            );
        } catch (\Throwable $e) {
            Log::error('Contact form email failed: ' . $e->getMessage());
            return back()->withInput()->withErrors(['message' => 'Sorry, that didn’t send. Please email ' . $to . ' instead.']);
        }
        return redirect('/contact')->with('ok', 'Thanks, ' . $d['name'] . '. We’ll reply to ' . $d['email'] . ' within one working day.');
    }

    public function sitemap()
    {
        $site = config('booksuite.site_url');
        $urls = array_merge([''], ['pricing', 'demos', 'marketing', 'support'], self::PAGES,
            array_map(fn ($k) => 'support/' . $k, array_keys(\App\Support\SupportArticles::TOPICS)), array_map(fn ($k, $a) => 'support/' . $a[0] . '/' . $k, array_keys(\App\Support\SupportArticles::ARTICLES), \App\Support\SupportArticles::ARTICLES),
            array_map(fn ($k) => 'modules/' . $k, array_keys(\App\Support\SiteModules::MODULES)), array_map(fn ($k) => 'for/' . $k, array_keys(\App\Support\SiteModules::SECTORS)), array_map(fn ($k) => 'features/' . $k, array_keys(\App\Support\Features::ALL)));
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>' . e($site . '/' . $u) . '</loc></url>';
        }
        return response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(Request $request)
    {
        $site = parse_url(config('booksuite.site_url'), PHP_URL_HOST);
        $body = $request->getHost() === $site
            ? "User-agent: *\nAllow: /\nSitemap: " . config('booksuite.site_url') . "/sitemap.xml\n"
            : "User-agent: *\nDisallow: /app\nDisallow: /admin\nDisallow: /b/\nAllow: /r/\n";
        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
