<?php

namespace App\Support;

use App\Models\AppToken;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/** Push notifications to the staff app, through Expo's push service (it passes them on to Apple and Google). */
class Push
{
    public const URL = 'https://exp.host/--/api/v2/push/send';

    /** Everyone who works at this business and has the app with notifications on. Sent after the page has answered. */
    public static function venue(Restaurant $r, string $title, string $body, array $data = [], ?int $exceptUser = null): void
    {
        $userIds = $r->users()->pluck('users.id');
        if ($r->group_id) {
            $userIds = $userIds->merge(User::whereHas('groups', fn ($q) => $q->where('groups.id', $r->group_id))->pluck('id'));
        }
        $userIds = $userIds->unique()->reject(fn ($id) => $id === $exceptUser);
        if ($userIds->isEmpty()) {
            return;
        }
        $tokens = AppToken::whereIn('user_id', $userIds)->where('push_on', true)->whereNotNull('push_token')->pluck('push_token')->unique()->values();
        if ($tokens->isEmpty()) {
            return;
        }
        $data = $data + ['venue' => $r->slug];
        $messages = $tokens->map(fn ($t) => ['to' => $t, 'title' => $title, 'body' => $body, 'data' => $data, 'sound' => 'default', 'channelId' => 'bookings', 'priority' => 'high'])->all();
        $send = function () use ($messages) {
            self::send($messages);
        };
        app()->runningInConsole() && ! app()->runningUnitTests() ? $send() : dispatch($send)->afterResponse();
    }

    public static function send(array $messages): void
    {
        foreach (array_chunk($messages, 100) as $chunk) {
            try {
                $res = Http::timeout(8)->acceptJson()->asJson()->post(self::URL, $chunk);
                foreach ((array) $res->json('data') as $i => $ticket) {
                    // A phone that removed the app: stop sending to it.
                    if (($ticket['status'] ?? '') === 'error' && (($ticket['details']['error'] ?? '') === 'DeviceNotRegistered')) {
                        AppToken::where('push_token', $chunk[$i]['to'] ?? '')->update(['push_token' => null]);
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
