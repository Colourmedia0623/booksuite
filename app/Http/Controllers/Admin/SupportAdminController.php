<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Answering support requests. */
class SupportAdminController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['open', 'answered', 'closed', 'all'], true) ? $request->query('tab') : 'open';
        $q = SupportRequest::query();
        match ($tab) {
            'open' => $q->whereIn('status', ['open', 'waiting']),
            'answered', 'closed' => $q->where('status', $tab),
            default => null,
        };
        $list = $q->orderByRaw("priority = 'critical' desc")->orderByDesc('updated_at')->paginate(50)->withQueryString();
        return view('admin.support', ['list' => $list, 'tab' => $tab, 'openCount' => SupportRequest::whereIn('status', ['open', 'waiting'])->count()]);
    }

    public function show(SupportRequest $support)
    {
        return view('admin.support-show', ['s' => $support]);
    }

    public function update(Request $request, SupportRequest $support)
    {
        if ($request->filled('status')) {
            $request->validate(['status' => 'in:' . implode(',', array_keys(SupportRequest::STATUSES))]);
            $support->update(['status' => $request->input('status')]);
            return back()->with('ok', 'Marked ' . strtolower($support->statusLabel()) . '.');
        }
        $d = $request->validate(['text' => 'required|string|max:6000']);
        $support->addReply('us', $request->user()->name ?: 'BookSuite support', $d['text']);
        try {
            Mail::send('mail.support', ['s' => $support->fresh(), 'kind' => 'answered'], fn ($m) => $m->to($support->email)->subject('Re: ' . $support->subject . ' [' . $support->ref . ']'));
        } catch (\Throwable $e) {
            Log::error('Support reply email failed: ' . $e->getMessage());
            return back()->with('ok', 'Reply saved, but the email didn’t send. They can still see it on their request page.');
        }
        return back()->with('ok', 'Reply sent to ' . $support->email . '.');
    }
}
