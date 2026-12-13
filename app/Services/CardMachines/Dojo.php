<?php

namespace App\Services\CardMachines;

use App\Models\CardAttempt;
use App\Models\CardReader;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Http;

/**
 * Dojo card machines through Dojo's Pay at Counter API. The restaurant pastes its Dojo API key.
 * Live payments also need BookSuite's software-house and reseller IDs, which Dojo issues to partners.
 */
class Dojo implements Driver
{
    private const BASE = 'https://api.dojo.tech';
    private const VERSION = '2024-02-05';

    public function ready(Restaurant $r): bool
    {
        return (bool) CardMachines::secret($r, 'card_dojo_key');
    }

    /** Card machines on the Dojo account that are ready to use: [terminalId => label]. */
    public function terminals(Restaurant $r): array
    {
        $res = $this->http($r)->get('/terminals', ['statuses' => 'Available']);
        if (! $res->successful()) {
            throw new CardMachineException('Dojo: ' . $this->error($res));
        }
        $out = [];
        foreach ((array) ($res->json('terminals') ?? $res->json()) as $t) {
            if (! empty($t['terminalId'])) {
                $out[$t['terminalId']] = trim(($t['name'] ?? '') . ' ' . $t['terminalId']);
            }
        }
        return $out;
    }

    public function pair(Restaurant $r, string $code, string $name): array
    {
        $code = trim($code);
        $known = $this->terminals($r);
        if (! isset($known[$code])) {
            throw new CardMachineException('Dojo doesn’t list card machine ' . $code . ' as available on your account. Check it’s on and logged in.');
        }
        return [$code, $name, ['label' => $known[$code]]];
    }

    public function start(CardAttempt $a, CardReader $reader): string
    {
        $r = $a->restaurant;
        $pi = $this->http($r)->post('/payment-intents', [
            'amount' => ['value' => $a->total(), 'currencyCode' => \App\Support\Region::currency($a->restaurant)],
            'reference' => 'Bill ' . $a->check->number, 'description' => $r->name . ', bill #' . $a->check->number,
            'captureMode' => 'Auto',
        ]);
        if (! $pi->successful()) {
            throw new CardMachineException('Dojo: ' . $this->error($pi));
        }
        $piId = (string) $pi->json('id');
        $sess = $this->http($r)->post('/terminal-sessions', ['terminalId' => $reader->external_id, 'details' => ['sessionType' => 'Sale', 'sale' => ['paymentIntentId' => $piId]]]);
        if (! $sess->successful()) {
            throw new CardMachineException('Dojo: ' . $this->error($sess) . ' Check the card machine is on and not busy.');
        }
        $a->meta = ['payment_intent' => $piId];
        return (string) $sess->json('id');
    }

    public function check(CardAttempt $a): array
    {
        try {
            $res = $this->http($a->restaurant)->timeout(6)->get('/terminal-sessions/' . rawurlencode($a->external_ref));
        } catch (\Throwable) {
            return ['status' => 'pending', 'message' => null];
        }
        $st = (string) $res->json('status');
        return match ($st) {
            'Captured', 'Authorized' => ['status' => 'succeeded', 'message' => null, 'ref' => $a->meta['payment_intent'] ?? $a->external_ref],
            'Declined' => ['status' => 'failed', 'message' => 'The card was declined.'],
            'Canceled', 'Expired' => ['status' => 'failed', 'message' => $st === 'Expired' ? 'The card machine timed out.' : 'Cancelled on the card machine.'],
            'SignatureVerificationRequired' => ['status' => 'signature', 'message' => 'Check the guest’s signature against their card.'],
            default => ['status' => 'pending', 'message' => null],
        };
    }

    public function signature(CardAttempt $a, bool $ok): void
    {
        $this->http($a->restaurant)->put('/terminal-sessions/' . rawurlencode($a->external_ref) . '/signature', ['accepted' => $ok]);
    }

    public function cancel(CardAttempt $a): void
    {
        try {
            $this->http($a->restaurant)->timeout(6)->put('/terminal-sessions/' . rawurlencode($a->external_ref) . '/cancel');
        } catch (\Throwable) {
        }
    }

    private function http(Restaurant $r)
    {
        $key = CardMachines::secret($r, 'card_dojo_key');
        if (! $key) {
            throw new CardMachineException('Add your Dojo API key in Settings → Card machines first.');
        }
        $sandbox = str_starts_with($key, 'sk_sandbox_');
        return Http::baseUrl(self::BASE)->acceptJson()->asJson()->timeout(15)->withHeaders([
            'Authorization' => 'Basic ' . $key,
            'version' => self::VERSION,
            'software-house-id' => $r->setting('card_dojo_software_house') ?: config('services.dojo.software_house_id') ?: ($sandbox ? 'softwareHouse1' : ''),
            'reseller-id' => $r->setting('card_dojo_reseller') ?: config('services.dojo.reseller_id') ?: ($sandbox ? 'reseller1' : ''),
        ]);
    }

    private function error($res): string
    {
        $j = $res->json();
        $m = $j['title'] ?? $j['detail'] ?? $j['message'] ?? null;
        if (! $m && isset($j['errors'])) {
            $m = is_array($j['errors']) ? json_encode($j['errors']) : (string) $j['errors'];
        }
        return ($m ?: 'error ' . $res->status()) . '.';
    }
}
