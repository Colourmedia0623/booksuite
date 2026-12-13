<?php

namespace App\Services\CardMachines;

use App\Models\CardAttempt;
use App\Models\CardReader;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Http;

/**
 * SumUp Solo readers through SumUp's Cloud API. The restaurant pastes its own SumUp API key and
 * merchant code; each Solo is paired with the code it shows under Connections → API → Connect.
 */
class SumUp implements Driver
{
    private const BASE = 'https://api.sumup.com';

    public function ready(Restaurant $r): bool
    {
        return (bool) ($this->key($r) && $r->setting('card_sumup_merchant'));
    }

    public function pair(Restaurant $r, string $code, string $name): array
    {
        $res = $this->http($r)->post('/v0.1/merchants/' . $this->merchant($r) . '/readers', ['pairing_code' => strtoupper(trim($code)), 'name' => $name]);
        if (! $res->successful()) {
            throw new CardMachineException('SumUp couldn’t pair that reader: ' . $this->error($res) . ' Pairing codes last five minutes, so make a new one on the Solo if needed.');
        }
        $j = $res->json('data') ?? $res->json();
        return [(string) ($j['id'] ?? ''), $name, ['status' => $j['status'] ?? null]];
    }

    public function start(CardAttempt $a, CardReader $reader): string
    {
        $r = $a->restaurant;
        $body = [
            'total_amount' => ['currency' => \App\Support\Region::currency($a->restaurant), 'minor_unit' => 2, 'value' => $a->total()],
            'description' => 'Bill #' . $a->check->number . ', ' . $r->name,
            'return_url' => route('hooks.sumup', $a->token),
        ];
        $appId = $r->setting('card_sumup_app_id') ?: config('services.sumup.app_id');
        $aff = $this->secret($r, 'card_sumup_affiliate') ?: config('services.sumup.affiliate_key');
        if ($appId && $aff) {
            $body['affiliate'] = ['app_id' => $appId, 'key' => $aff];
        }
        $res = $this->http($r)->post('/v0.1/merchants/' . $this->merchant($r) . '/readers/' . $reader->external_id . '/checkout', $body);
        if (! $res->successful()) {
            throw new CardMachineException('SumUp: ' . $this->error($res) . ' Check the Solo is switched on, online and not in the middle of another payment.');
        }
        $j = $res->json('data') ?? $res->json();
        return (string) ($j['client_transaction_id'] ?? '');
    }

    public function check(CardAttempt $a): array
    {
        // SumUp tells us by webhook (see hooks.sumup); this is the fallback.
        if ($a->status !== 'pending') {
            return ['status' => $a->status, 'message' => $a->failure];
        }
        $r = $a->restaurant;
        try {
            $res = $this->http($r)->timeout(6)->get('/v2.1/merchants/' . $this->merchant($r) . '/transactions', ['client_transaction_id' => $a->external_ref]);
        } catch (\Throwable) {
            return ['status' => 'pending', 'message' => null];
        }
        if ($res->successful()) {
            $st = strtoupper((string) $res->json('status'));
            if ($st === 'SUCCESSFUL') {
                return ['status' => 'succeeded', 'message' => null, 'ref' => (string) ($res->json('transaction_code') ?? $a->external_ref)];
            }
            if (in_array($st, ['FAILED', 'CANCELLED'], true)) {
                return ['status' => 'failed', 'message' => 'The payment didn’t go through.'];
            }
        }
        return ['status' => 'pending', 'message' => null];
    }

    public function cancel(CardAttempt $a): void
    {
        $r = $a->restaurant;
        try {
            $this->http($r)->timeout(6)->post('/v0.1/merchants/' . $this->merchant($r) . '/readers/' . $a->reader->external_id . '/terminate');
        } catch (\Throwable) {
        }
    }

    private function http(Restaurant $r)
    {
        if (! $this->ready($r)) {
            throw new CardMachineException('Add your SumUp API key and merchant code in Settings → Card machines first.');
        }
        return Http::baseUrl(self::BASE)->withToken($this->key($r))->acceptJson()->asJson()->timeout(15);
    }

    private function key(Restaurant $r): ?string { return $this->secret($r, 'card_sumup_key'); }

    private function merchant(Restaurant $r): string { return rawurlencode((string) $r->setting('card_sumup_merchant')); }

    private function secret(Restaurant $r, string $k): ?string { return CardMachines::secret($r, $k); }

    private function error($res): string
    {
        $j = $res->json();
        return (string) ($j['detail'] ?? $j['message'] ?? $j['error_message'] ?? $j['title'] ?? ('error ' . $res->status())) . '.';
    }
}
