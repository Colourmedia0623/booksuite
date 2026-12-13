<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Restaurant;
use App\Services\Inbox;
use Illuminate\Http\Request;

/** The website chat bubble: guests write, the assistant or the team answer. */
class ChatController extends Controller
{
    public function send(Request $request, Restaurant $restaurant, Inbox $inbox)
    {
        abort_unless($restaurant->setting('chat_on') && $restaurant->hasAccess(), 404);
        $d = $request->validate(['token' => 'nullable|string|size:40', 'message' => 'required|string|max:2000', 'name' => 'nullable|string|max:120', 'email' => 'nullable|email|max:190']);
        $c = ! empty($d['token']) ? Conversation::where('restaurant_id', $restaurant->id)->where('token', $d['token'])->first() : null;
        $c ??= $inbox->startWeb($restaurant, $d['name'] ?? null, $d['email'] ?? null);
        if (! empty($d['email']) && ! $c->contact) {
            $c->forceFill(['contact' => $d['email'], 'name' => $c->name ?: ($d['name'] ?? null)])->save();
        }
        $inbox->fromGuest($c, $d['message']);
        return $this->cors(response()->json(['token' => $c->token] + $this->thread($c->fresh())));
    }

    public function poll(Restaurant $restaurant, string $token)
    {
        $c = Conversation::where('restaurant_id', $restaurant->id)->where('token', $token)->firstOrFail();
        return $this->cors(response()->json($this->thread($c))->header('Cache-Control', 'no-store'));
    }

    /** The bubble can sit on the restaurant's own website, so its calls come from there. */
    public function preflight()
    {
        return $this->cors(response('', 204));
    }

    private function cors($res)
    {
        return $res->header('Access-Control-Allow-Origin', '*')->header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')->header('Access-Control-Allow-Headers', 'Content-Type, Accept')->header('Access-Control-Max-Age', '86400');
    }

    private function thread(Conversation $c): array
    {
        return [
            'waiting' => $c->needs_staff,
            'messages' => $c->messages()->reorder('id', 'desc')->limit(50)->get()->reverse()->values()->map(fn ($m) => ['id' => $m->id, 'from' => $m->from, 'body' => $m->body, 'links' => $m->meta['links'] ?? []]),
        ];
    }
}
