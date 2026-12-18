<?php

namespace App\Services\CardMachines;

use App\Models\CardAttempt;
use App\Models\CardReader;
use App\Models\Restaurant;
use App\Services\Payments;
use Stripe\Exception\ApiErrorException;

/**
 * Stripe Terminal smart readers (WisePOS E, S700), driven from the server: no app or SDK on the till.
 * Payments are destination charges into the restaurant's own Stripe account, like the rest of BookSuite.
 */
class StripeTerminal implements Driver
{
    public function __construct(private Payments $payments) {}

    public function ready(Restaurant $r): bool
    {
        return $this->payments->enabled($r) && $r->connect_id && $r->connect_ready;
    }

    public function testMode(?Restaurant $r = null): bool
    {
        return str_starts_with((string) $this->payments->secret($r), 'sk_test_');
    }

    public function pair(Restaurant $r, string $code, string $name): array
    {
        $this->mustBeReady($r);
        try {
            $reader = $this->payments->stripe($r)->terminal->readers->create([
                'registration_code' => $code, 'label' => $name, 'location' => $this->location($r),
            ]);
        } catch (ApiErrorException $e) {
            throw new CardMachineException('Stripe couldn’t link that reader: ' . $e->getMessage());
        }
        return [$reader->id, $name, ['device' => $reader->device_type, 'serial' => $reader->serial_number]];
    }

    public function start(CardAttempt $a, CardReader $reader): string
    {
        $r = $a->restaurant;
        $this->mustBeReady($r);
        $s = $this->payments->stripe($r);
        try {
            $pi = $s->paymentIntents->create([
                'amount' => $a->total(), 'currency' => \App\Support\Region::stripeCurrency($a->restaurant),
                'payment_method_types' => ['card_present'], 'capture_method' => 'automatic',
                ...$this->payments->route($r),
                'description' => 'Bill #' . $a->check->number . ', ' . $r->name,
                'metadata' => ['check_id' => $a->check_id, 'card_attempt' => $a->id, 'tip' => $a->tip_pence],
            ]);
            $s->terminal->readers->processPaymentIntent($reader->external_id, ['payment_intent' => $pi->id]);
        } catch (ApiErrorException $e) {
            throw new CardMachineException($this->friendly($e));
        }
        return $pi->id;
    }

    public function check(CardAttempt $a): array
    {
        $s = $this->payments->stripe($a->restaurant);
        try {
            $pi = $s->paymentIntents->retrieve($a->external_ref);
            if ($pi->status === 'succeeded') {
                return ['status' => 'succeeded', 'message' => null, 'ref' => $pi->latest_charge ?? $pi->id];
            }
            if ($pi->status === 'canceled') {
                return ['status' => 'cancelled', 'message' => 'Cancelled.'];
            }
            $reader = $s->terminal->readers->retrieve($a->reader->external_id);
            $act = $reader->action;
            if ($act && ($act->process_payment_intent->payment_intent ?? null) === $pi->id && $act->status === 'failed') {
                return ['status' => 'failed', 'message' => $act->failure_message ?: 'The card was declined.'];
            }
        } catch (ApiErrorException $e) {
            return ['status' => 'pending', 'message' => null];
        }
        return ['status' => 'pending', 'message' => null];
    }

    public function cancel(CardAttempt $a): void
    {
        $s = $this->payments->stripe($a->restaurant);
        try {
            $s->terminal->readers->cancelAction($a->reader->external_id);
        } catch (ApiErrorException) {
        }
        try {
            $s->paymentIntents->cancel($a->external_ref);
        } catch (ApiErrorException) {
        }
    }

    /** Test mode only: pretend a card was tapped on a simulated reader. */
    public function simulate(CardAttempt $a): void
    {
        abort_unless($this->testMode($a->restaurant), 404);
        $this->payments->stripe($a->restaurant)->testHelpers->terminal->readers->presentPaymentMethod($a->reader->external_id);
    }

    /** The restaurant's Terminal location: made once, from its address. */
    private function location(Restaurant $r): string
    {
        if ($id = $r->setting('card_stripe_location')) {
            return $id;
        }
        if (! $r->address || ! $r->town || ! $r->postcode) {
            throw new CardMachineException('Add the restaurant’s address, town and postcode in Settings first. Stripe needs them to set up card readers.');
        }
        $loc = $this->payments->stripe($r)->terminal->locations->create([
            'display_name' => mb_substr($r->name, 0, 100),
            'address' => ['line1' => $r->address, 'city' => $r->town, 'postal_code' => $r->postcode, 'country' => 'GB'],
            'metadata' => ['restaurant_id' => $r->id],
        ]);
        $settings = $r->settings ?? [];
        $settings['card_stripe_location'] = $loc->id;
        $r->settings = $settings;
        $r->save();
        return $loc->id;
    }

    private function mustBeReady(Restaurant $r): void
    {
        if (! $this->ready($r)) {
            throw new CardMachineException('Connect Stripe first, in Settings → Deposits. Card readers pay into the same account.');
        }
    }

    private function friendly(ApiErrorException $e): string
    {
        $m = $e->getMessage();
        if (str_contains($m, 'offline') || str_contains($m, 'not online')) {
            return 'The card reader is offline. Check it’s switched on and connected to the internet.';
        }
        if (str_contains($m, 'busy') || str_contains($m, 'in progress')) {
            return 'The card reader is busy with another payment. Cancel that one on the reader, or wait a moment.';
        }
        return 'Stripe: ' . $m;
    }
}
