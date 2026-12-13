<?php

namespace App\Services;

use App\Models\Check;
use App\Models\CheckItem;
use App\Models\MenuItem;
use App\Models\OfflineOp;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Plays back what a till did while the internet was down, in the order it happened.
 * Bills and lines made offline have the device's own ids ("L…", "i…"); these are matched
 * to the real ones as they're created. Each change is recorded so sending it twice is harmless.
 * The server still decides prices: anything that comes out differently is reported back.
 */
class TillSync
{
    public const KINDS = ['open', 'add', 'product', 'custom', 'send', 'discount', 'service', 'details', 'move', 'voidcheck', 'pay', 'qty', 'void'];

    private array $checks = [];
    private array $items = [];
    private array $paidOn = [];

    public function __construct(private Till $till) {}

    /** @return array{done: string[], checks: array, items: array, problems: string[]} */
    public function run(Restaurant $r, array $ops): array
    {
        $done = [];
        $problems = [];
        // Bills and lines this device made offline that an earlier sync already created.
        $refs = collect($ops)->flatMap(fn ($o) => [$o['check'] ?? null, $o['item'] ?? null, $o['ref'] ?? null])->filter(fn ($x) => is_string($x) && preg_match('/^[Li]/', $x))->unique();
        if ($refs->isNotEmpty()) {
            foreach (OfflineOp::where('restaurant_id', $r->id)->whereIn('local_ref', $refs)->whereNotNull('real_id')->get() as $o) {
                $this->remember($o->local_ref, $o->real_id);
            }
        }
        foreach (array_slice($ops, 0, 2000) as $op) {
            $uid = (string) ($op['uid'] ?? '');
            $kind = (string) ($op['op'] ?? '');
            if (! preg_match('/^[A-Za-z0-9_-]{6,60}$/', $uid) || ! in_array($kind, self::KINDS, true)) {
                continue;
            }
            if (OfflineOp::seen($r->id, $uid)) {
                $done[] = $uid;
                continue;
            }
            $real = null;
            $problem = null;
            try {
                $real = DB::transaction(fn () => $this->apply($r, $kind, $op));
            } catch (ValidationException $e) {
                $problem = collect($e->errors())->flatten()->first();
            } catch (HttpExceptionInterface $e) {
                $problem = $e->getMessage() ?: 'That couldn’t be done.';
            } catch (\Throwable $e) {
                report($e);
                $problem = 'Something went wrong saving this.';
            }
            if ($problem) {
                $problems[] = $this->describe($r, $kind, $op) . ': ' . $problem;
            }
            $local = is_string($op['ref'] ?? null) ? mb_substr($op['ref'], 0, 40) : null;
            OfflineOp::record($r->id, $uid, $kind, $local, $real, $problem);
            $done[] = $uid;
        }
        // A bill paid in full offline that still owes something now: prices must have changed.
        foreach (array_unique($this->paidOn) as $id) {
            $c = Check::with('items', 'payments', 'table')->find($id);
            if ($c && $c->status === 'open' && $c->due() > 0) {
                $problems[] = $c->label() . ' (bill #' . $c->number . ') still has ' . \App\Support\Region::money($c->due(), $c->restaurant, true) . ' to pay after syncing. A price may have changed while you were offline.';
            }
        }
        if ($done) {
            $this->till->audit($r, null, 'offline_sync', null, ['changes' => count($done), 'problems' => count($problems)]);
        }
        return ['done' => $done, 'checks' => $this->checks, 'items' => $this->items, 'problems' => $problems];
    }

    private function remember(string $local, int $real): void
    {
        if ($local[0] === 'L') {
            $this->checks[$local] = $real;
        } else {
            $this->items[$local] = $real;
        }
    }

    private function apply(Restaurant $r, string $kind, array $op): ?int
    {
        $staff = PosStaff::where('restaurant_id', $r->id)->find((int) ($op['staff'] ?? 0));
        abort_unless($staff, 422, 'The person who did this is no longer on the till.');
        $approver = ! empty($op['approver']) ? PosStaff::where('restaurant_id', $r->id)->find((int) $op['approver']) : null;
        $this->till->preApproved = $approver && $approver->isManager() ? $approver : null;
        $at = $this->when($op['at'] ?? null);
        $this->till->onTill = ! empty($op['till']) ? $r->tills()->find((int) $op['till']) : null;
        $this->till->onTill ??= $r->mainTill();
        $d = (array) ($op['data'] ?? []);

        try {
            if ($kind === 'open') {
                $table = ! empty($d['table_id']) ? $r->tables()->find((int) $d['table_id']) : null;
                $c = $this->till->open($r, $staff, $table, (int) ($d['covers'] ?? 0), isset($d['name']) ? mb_substr((string) $d['name'], 0, 80) : null);
                if ($c->wasRecentlyCreated) {
                    $c->forceFill(['created_at' => $at])->saveQuietly();
                }
                $this->remember((string) $op['ref'], $c->id);
                return $c->id;
            }
            if (in_array($kind, ['qty', 'void'], true)) {
                $item = $this->item($r, $op['item'] ?? null);
                if ($kind === 'qty') {
                    abort_unless($item->status === 'held', 422, $item->name . ' had already gone to the kitchen.');
                    $q = max(0, min(99, (int) ($d['qty'] ?? 0)));
                    $q ? $item->update(['qty' => $q]) : $item->delete();
                } else {
                    $this->till->void($item, $staff, isset($d['reason']) ? (string) $d['reason'] : null, null);
                }
                return null;
            }

            $c = $this->check($r, $op['check'] ?? null);
            switch ($kind) {
                case 'add':
                    $m = MenuItem::with('section')->where('restaurant_id', $r->id)->find((int) ($d['item_id'] ?? 0));
                    abort_unless($m, 422, 'A dish sold offline has since been deleted from the menu.');
                    $i = $this->till->add($c, $staff, $m, max(1, (int) ($d['qty'] ?? 1)), (array) ($d['opts'] ?? []), $d['notes'] ?? null,
                        isset($d['seat']) ? (int) $d['seat'] : null, isset($d['course']) ? (int) $d['course'] : null, true);
                    $this->stamp($i, $at);
                    $this->remember((string) $op['ref'], $i->id);
                    return $i->id;
                case 'product':
                    $p = $r->stockItems()->find((int) ($d['product_id'] ?? 0));
                    abort_unless($p, 422, 'A product sold offline has since been deleted.');
                    $i = $this->till->addProduct($c, $staff, $p, max(1, (int) ($d['qty'] ?? 1)));
                    $this->stamp($i, $at);
                    $this->remember((string) $op['ref'], $i->id);
                    return $i->id;
                case 'custom':
                    $i = $this->till->addCustom($c, $staff, (string) ($d['name'] ?? 'Item'), (int) ($d['pence'] ?? 0), (float) ($d['vat'] ?? \App\Support\Region::of($c->restaurant)['rate']), null);
                    $this->stamp($i, $at);
                    $this->remember((string) $op['ref'], $i->id);
                    return $i->id;
                case 'send':
                    $before = (int) Ticket::where('restaurant_id', $r->id)->max('id');
                    $this->till->send($c, $staff, ! empty($d['course']) ? (int) $d['course'] : null);
                    // The kitchen was told while offline, so these don't go on their screen now (no double cooking).
                    Ticket::where('restaurant_id', $r->id)->where('check_id', $c->id)->where('id', '>', $before)
                        ->update(['status' => 'done', 'done_at' => now(), 'created_at' => $at]);
                    CheckItem::where('check_id', $c->id)->where('sent_at', '>=', now()->subMinute())->update(['sent_at' => $at]);
                    return null;
                case 'discount':
                    $this->till->discount($c, $staff, isset($d['percent']) ? (int) $d['percent'] : null, isset($d['pence']) ? (int) $d['pence'] : null, $d['note'] ?? null, null);
                    return null;
                case 'service':
                    $this->till->service($c, $staff, (float) ($d['percent'] ?? 0));
                    return null;
                case 'details':
                    $c->update(array_filter(['covers' => isset($d['covers']) ? max(0, min(200, (int) $d['covers'])) : null, 'name' => isset($d['name']) ? mb_substr((string) $d['name'], 0, 80) : null], fn ($v) => $v !== null));
                    return null;
                case 'move':
                    $this->till->move($c, $staff, ! empty($d['table_id']) ? $r->tables()->find((int) $d['table_id']) : null);
                    return null;
                case 'voidcheck':
                    $this->till->voidCheck($c, $staff, isset($d['reason']) ? (string) $d['reason'] : null, null);
                    return null;
                case 'pay':
                    $method = ($d['method'] ?? '') === 'cash' ? 'cash' : 'card';
                    $p = $this->till->pay($c, $staff, $method, max(0, (int) ($d['amount'] ?? 0)), max(0, (int) ($d['tip'] ?? 0)), $method === 'cash' && isset($d['tendered']) ? (int) $d['tendered'] : null);
                    $p->forceFill(['created_at' => $at])->saveQuietly();
                    $c->refresh();
                    if ($c->status === 'paid') {
                        $c->forceFill(['closed_at' => $at])->saveQuietly();
                    }
                    $this->paidOn[] = $c->id;
                    return $p->id;
            }
        } finally {
            $this->till->preApproved = null;
        }
        return null;
    }

    private function stamp(CheckItem $i, CarbonImmutable $at): void
    {
        $i->forceFill(['created_at' => $at])->saveQuietly();
    }

    private function check(Restaurant $r, mixed $ref): Check
    {
        $id = is_string($ref) && str_starts_with($ref, 'L') ? ($this->checks[$ref] ?? null) : (is_numeric($ref) ? (int) $ref : null);
        $c = $id ? Check::where('restaurant_id', $r->id)->find($id) : null;
        abort_unless($c, 422, 'The bill this belonged to couldn’t be found.');
        return $c;
    }

    private function item(Restaurant $r, mixed $ref): CheckItem
    {
        $id = is_string($ref) && str_starts_with($ref, 'i') ? ($this->items[$ref] ?? null) : (is_numeric($ref) ? (int) $ref : null);
        $i = $id ? CheckItem::with('check')->find($id) : null;
        abort_unless($i && $i->check && $i->check->restaurant_id === $r->id, 422, 'That line is no longer on the bill.');
        return $i;
    }

    /** When it happened on the device: no later than now, no earlier than a week ago. */
    private function when(mixed $at): CarbonImmutable
    {
        try {
            $t = CarbonImmutable::parse((string) $at)->utc();
        } catch (\Throwable) {
            return CarbonImmutable::now();
        }
        return $t->isFuture() || $t->lt(now()->subDays(7)) ? CarbonImmutable::now() : $t;
    }

    private function describe(Restaurant $r, string $kind, array $op): string
    {
        $what = ['open' => 'Opening a bill', 'add' => 'Adding a dish', 'product' => 'Adding a product', 'custom' => 'Adding an item', 'send' => 'Sending to the kitchen',
            'discount' => 'A discount', 'service' => 'Service charge', 'details' => 'Bill details', 'move' => 'Moving a bill', 'voidcheck' => 'Cancelling a bill',
            'pay' => 'A payment', 'qty' => 'Changing a quantity', 'void' => 'A void'][$kind] ?? 'A change';
        $label = is_string($op['label'] ?? null) ? mb_substr($op['label'], 0, 60) : null;
        $time = $this->when($op['at'] ?? null);
        return $what . ($label ? ' on ' . $label : '') . ' at ' . $r->wallTime($time)->format('H:i');
    }
}
