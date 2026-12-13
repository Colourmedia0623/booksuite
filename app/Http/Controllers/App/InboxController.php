<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Restaurant;
use App\Services\Assistant;
use App\Services\Inbox;
use Illuminate\Http\Request;

/** The inbox: every guest conversation (web chat, texts, emails) in one place, answered by the team or the assistant. */
class InboxController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $show = in_array($request->query('show'), ['all', 'closed'], true) ? $request->query('show') : 'open';
        $list = Conversation::where('restaurant_id', $restaurant->id)
            ->when($show === 'open', fn ($q) => $q->where('status', 'open'))->when($show === 'closed', fn ($q) => $q->where('status', 'closed'))
            ->orderByDesc('needs_staff')->orderByDesc('last_at')->limit(100)->with(['messages' => fn ($q) => $q->reorder('id', 'desc')->limit(1)])->get();
        $c = $request->query('c') ? Conversation::where('restaurant_id', $restaurant->id)->with('messages.user', 'guest')->find((int) $request->query('c')) : null;
        if ($c && $c->unread) {
            $c->forceFill(['unread' => 0])->save();
        }
        return view('app.inbox', ['list' => $list, 'c' => $c, 'show' => $show, 'aiReady' => app(Assistant::class)->ready($restaurant), 'aiAllowed' => $restaurant->allows('assistant'), 'keySet' => (bool) config('booksuite.ai.key')]);
    }

    public function reply(Request $request, Restaurant $restaurant, Conversation $conversation, Inbox $inbox)
    {
        abort_unless($conversation->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['body' => 'required|string|max:4000']);
        $inbox->fromStaff($conversation, $d['body'], $request->user()->id);
        return redirect()->route('app.inbox', [$restaurant, 'c' => $conversation->id]);
    }

    public function update(Request $request, Restaurant $restaurant, Conversation $conversation)
    {
        abort_unless($conversation->restaurant_id === $restaurant->id, 404);
        $do = $request->validate(['do' => 'required|in:close,reopen,ai_on,ai_off,done'])['do'];
        $conversation->forceFill(match ($do) {
            'close' => ['status' => 'closed', 'needs_staff' => false], 'reopen' => ['status' => 'open'],
            'ai_on' => ['ai_on' => true, 'needs_staff' => false], 'ai_off' => ['ai_on' => false], 'done' => ['needs_staff' => false],
        })->save();
        return redirect()->route('app.inbox', [$restaurant, 'c' => $conversation->id]);
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['assistant_name' => 'nullable|string|max:40', 'assistant_notes' => 'nullable|string|max:4000']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'assistant_name' => trim((string) ($d['assistant_name'] ?? '')) ?: null, 'assistant_notes' => $d['assistant_notes'] ?? null,
            'chat_on' => $request->boolean('chat_on'), 'assistant_sms' => $request->boolean('assistant_sms'),
        ]);
        $restaurant->save();
        return back()->with('ok', 'Assistant settings saved.');
    }
}
