<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SupportRequest;
use App\Support\SupportArticles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** The support centre on booksuite.co.uk: help articles, and requests to the support team. */
class SupportController extends Controller
{
    public function home()
    {
        return view('public.support.home');
    }

    public function topic(string $topic)
    {
        $t = SupportArticles::topic($topic);
        abort_unless($t, 404);
        return view('public.support.topic', ['t' => $t, 'articles' => SupportArticles::inTopic($topic)]);
    }

    public function article(string $topic, string $article)
    {
        $a = SupportArticles::ARTICLES[$article] ?? null;
        abort_unless($a && $a[0] === $topic, 404);
        return view('public.support.article', ['t' => SupportArticles::topic($topic), 'slug' => $article, 'a' => $a,
            'more' => array_filter(SupportArticles::inTopic($topic), fn ($k) => $k !== $article, ARRAY_FILTER_USE_KEY)]);
    }

    public function form(Request $request)
    {
        return view('public.support.request', ['topic' => $request->query('topic'), 'priority' => $request->query('priority')]);
    }

    public function raise(Request $request)
    {
        if ($request->filled('website')) { // Bots fill hidden fields.
            return redirect('/support/request')->with('ok', 'Thanks, we’ll be in touch.');
        }
        $d = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'venue' => 'nullable|string|max:160',
            'topic' => 'nullable|in:' . implode(',', array_keys(SupportArticles::TOPICS)),
            'priority' => 'required|in:' . implode(',', array_keys(SupportRequest::PRIORITIES)),
            'subject' => 'required|string|max:160', 'message' => 'required|string|max:6000',
        ]);
        $s = SupportRequest::raise($d);
        $this->mail($s->email, 'We’ve got your request ' . $s->ref . ': ' . $s->subject, 'mail.support', ['s' => $s, 'kind' => 'received']);
        $this->mail(config('booksuite.company.email'), ($s->priority === 'critical' ? 'BUSINESS CRITICAL ' : '') . 'Support ' . $s->ref . ': ' . $s->subject, 'mail.support', ['s' => $s, 'kind' => 'staff'], $s->email);
        return redirect('/support/requests/' . $s->token)->with('ok', 'Thanks, ' . $s->name . '. We’ve emailed you a link to this page so you can follow your request.');
    }

    public function show(string $token)
    {
        $s = SupportRequest::where('token', $token)->firstOrFail();
        return view('public.support.show', ['s' => $s]);
    }

    public function reply(Request $request, string $token)
    {
        $s = SupportRequest::where('token', $token)->firstOrFail();
        $d = $request->validate(['text' => 'required|string|max:6000', 'close' => 'nullable|boolean']);
        $s->addReply('them', $s->name, $d['text']);
        if ($request->boolean('close')) {
            $s->update(['status' => 'closed']);
        }
        $this->mail(config('booksuite.company.email'), 'Reply on ' . $s->ref . ': ' . $s->subject, 'mail.support', ['s' => $s, 'kind' => 'staff-reply'], $s->email);
        return back()->with('ok', 'Sent. We’ll reply by email.');
    }

    private function mail(?string $to, string $subject, string $view, array $data, ?string $replyTo = null): void
    {
        if (! $to) {
            return;
        }
        try {
            Mail::send($view, $data, function ($m) use ($to, $subject, $replyTo) {
                $m->to($to)->subject($subject);
                if ($replyTo) {
                    $m->replyTo($replyTo);
                }
            });
        } catch (\Throwable $e) {
            Log::error('Support email failed: ' . $e->getMessage());
        }
    }
}
