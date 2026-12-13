<?php

namespace App\Services\CardMachines;

use App\Models\CardAttempt;
use App\Models\CardReader;
use App\Models\Restaurant;

/** One card machine provider. Errors are thrown as CardMachineException with a message staff can read. */
interface Driver
{
    /** Ready to use for this restaurant (account connected, keys in place). */
    public function ready(Restaurant $r): bool;

    /** Links a card machine. $code is the pairing/registration code shown on it, or the terminal id. Returns [external id, name, meta]. */
    public function pair(Restaurant $r, string $code, string $name): array;

    /** Sends the amount to the card machine. Returns the provider's reference for this payment. */
    public function start(CardAttempt $a, CardReader $reader): string;

    /** Checks how it's going: ['status' => pending|signature|succeeded|failed, 'message' => ?string]. */
    public function check(CardAttempt $a): array;

    public function cancel(CardAttempt $a): void;
}
