<?php

namespace App\Support;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A menu from a PDF or a photo: AI reads it and BookSuite makes a new, hidden menu with its sections and dishes,
 * so the business can check it before guests see it. The job runs after the page has answered; its progress is kept in the cache.
 */
class MenuImport
{
    public const TYPES = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public static function key(Restaurant $r, string $id): string
    {
        return 'menu-import:' . $r->id . ':' . $id;
    }

    public static function status(Restaurant $r, string $id): ?array
    {
        return Cache::get(self::key($r, $id));
    }

    private static function set(Restaurant $r, string $id, array $state): void
    {
        Cache::put(self::key($r, $id), $state + ['at' => now()->getTimestamp()], now()->addHours(2));
    }

    /** Store the upload and start reading it. Returns the job id. */
    public static function start(Restaurant $r, \Illuminate\Http\UploadedFile $file, ?string $name): string
    {
        $id = Str::random(24);
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $path = $file->storeAs('menu-imports', $r->id . '-' . $id . '.' . $ext, 'local');
        self::set($r, $id, ['state' => 'reading', 'file' => $file->getClientOriginalName()]);
        $run = function () use ($r, $id, $path, $ext, $name) {
            @set_time_limit(330);
            @ignore_user_abort(true);
            self::run($r, $id, $path, $ext, $name);
        };
        app()->runningInConsole() ? $run() : dispatch($run)->afterResponse();
        return $id;
    }

    public static function run(Restaurant $r, string $id, string $path, string $ext, ?string $name): void
    {
        try {
            $data = self::read($r, Storage::disk('local')->get($path), $ext);
            $menu = self::build($r, $data, $name);
            $count = $menu->sections->sum(fn ($s) => $s->items->count());
            self::set($r, $id, ['state' => 'done', 'menu' => $menu->id, 'name' => $menu->name, 'sections' => $menu->sections->count(), 'items' => $count]);
        } catch (\Throwable $e) {
            Log::warning('Menu import failed', ['restaurant' => $r->id, 'error' => mb_substr($e->getMessage(), 0, 300)]);
            self::set($r, $id, ['state' => 'failed', 'message' => $e instanceof MenuImportError ? $e->getMessage() : 'Something went wrong reading that menu. Please try again, or add the dishes by hand.']);
        } finally {
            Storage::disk('local')->delete($path);
        }
    }

    /** Ask AI to read the menu. Returns ['menu_name' => …, 'sections' => [...]]. */
    public static function read(Restaurant $r, string $bytes, string $ext): array
    {
        if (! config('booksuite.ai.key')) {
            throw new MenuImportError('Menu import isn’t available right now. Please add the dishes by hand.');
        }
        $media = self::TYPES[$ext] ?? null;
        if (! $media) {
            throw new MenuImportError('Upload a PDF, or a photo of the menu (JPG or PNG).');
        }
        $source = ['type' => 'base64', 'media_type' => $media, 'data' => base64_encode($bytes)];
        $file = $media === 'application/pdf' ? ['type' => 'document', 'source' => $source] : ['type' => 'image', 'source' => $source];
        $diet = implode(', ', array_map(fn ($k, $v) => "$k ({$v[1]})", array_keys(MenuItem::DIETARY), MenuItem::DIETARY));
        $allergens = implode(', ', array_keys(MenuItem::ALLERGENS));
        $prompt = <<<TXT
This is the menu of {$r->name}, a hospitality business. Read all of it and save it with the save_menu tool.

- Keep the menu's own sections, in order (for example Starters, Mains, Desserts, Wines). If it has no headings, make sensible ones.
- Write each dish name and description exactly as the menu does. Don't add or improve words. Leave out descriptions that aren't there.
- Prices: the number only, in the menu's currency, for example 7.5 for £7.50. If a dish has no price, leave price out.
- If a dish has several sizes or prices (glass and bottle, small and large, 6 or 12), put each in sizes with its price, smallest first.
- Dietary labels: only when the menu marks the dish (for example V, VG, GF, a key or a symbol). Use these keys: {$diet}. Use spicy, spicy2 or spicy3 only for chilli marks, one at most.
- Allergens: only those the menu itself lists for that dish. Use these keys: {$allergens}. Never guess allergens.
- Leave out things that aren't dishes or drinks: opening times, addresses, allergy notices, service charge notes.
TXT;
        $item = ['type' => 'object', 'properties' => [
            'name' => ['type' => 'string'], 'description' => ['type' => 'string'], 'price' => ['type' => 'number'],
            'sizes' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string'], 'price' => ['type' => 'number']], 'required' => ['name', 'price']]],
            'dietary' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => array_keys(MenuItem::DIETARY)]],
            'allergens' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => array_keys(MenuItem::ALLERGENS)]],
        ], 'required' => ['name']];
        $tool = ['name' => 'save_menu', 'description' => 'Save the menu that was read.', 'input_schema' => ['type' => 'object', 'properties' => [
            'menu_name' => ['type' => 'string', 'description' => 'The menu’s title if it has one, for example Dinner menu or Drinks. Otherwise empty.'],
            'readable' => ['type' => 'boolean', 'description' => 'False if this isn’t a menu or can’t be read.'],
            'sections' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string'], 'items' => ['type' => 'array', 'items' => $item]], 'required' => ['name', 'items']]],
        ], 'required' => ['readable', 'sections']]];

        $res = Http::timeout(300)->withHeaders(['x-api-key' => config('booksuite.ai.key'), 'anthropic-version' => '2023-06-01'])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('booksuite.ai.import_model') ?: config('booksuite.ai.model'),
                'max_tokens' => 32000,
                'tools' => [$tool],
                'tool_choice' => ['type' => 'tool', 'name' => 'save_menu'],
                'messages' => [['role' => 'user', 'content' => [$file, ['type' => 'text', 'text' => $prompt]]]],
            ]);
        if (! $res->successful()) {
            Log::warning('Menu import refused', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
            $msg = (string) $res->json('error.message');
            if (str_contains($msg, 'credit balance')) {
                throw new MenuImportError('Menu import is paused for a moment on our side. Please try again later, or add the dishes by hand.');
            }
            if ($res->status() === 413 || str_contains($msg, 'too large') || str_contains($msg, 'pages')) {
                throw new MenuImportError('That file is too big to read. Try a smaller PDF (up to 100 pages), or one menu at a time.');
            }
            throw new MenuImportError('We couldn’t read that menu just now. Please try again in a minute.');
        }
        $input = collect($res->json('content'))->firstWhere('type', 'tool_use')['input'] ?? null;
        if (! is_array($input) || empty($input['readable']) || empty($input['sections'])) {
            throw new MenuImportError('We couldn’t find a menu in that file. Try a clearer PDF or photo.');
        }
        return $input;
    }

    /** Make the menu, hidden until the business has checked it. */
    public static function build(Restaurant $r, array $data, ?string $name): Menu
    {
        $rate = (float) Region::of($r)['rate'];
        $orders = $r->allows('ordering');
        $menuName = trim((string) ($name ?: ($data['menu_name'] ?? ''))) ?: 'Imported menu';
        $m = new Menu(['name' => mb_substr($menuName, 0, 80), 'visible' => false, 'sort' => (int) $r->menus()->max('sort') + 1]);
        $m->restaurant_id = $r->id;
        $m->save();
        $money = fn ($v) => is_numeric($v) && $v >= 0 && $v < 100000 ? (float) $v : null;
        foreach (array_slice($data['sections'] ?? [], 0, 60) as $si => $sec) {
            $items = array_slice($sec['items'] ?? [], 0, 300);
            if (! $items) {
                continue;
            }
            $section = $m->sections()->create(['name' => mb_substr(trim((string) ($sec['name'] ?? '')) ?: 'Menu', 0, 80), 'sort' => $si]);
            foreach ($items as $ii => $it) {
                $itemName = trim((string) ($it['name'] ?? ''));
                if ($itemName === '') {
                    continue;
                }
                $sizes = collect($it['sizes'] ?? [])->filter(fn ($s) => trim((string) ($s['name'] ?? '')) !== '' && $money($s['price'] ?? null) !== null)->sortBy('price')->values();
                $price = $money($it['price'] ?? null);
                $options = [];
                if ($sizes->count() > 1) {
                    $base = (float) $sizes[0]['price'];
                    $price = $base;
                    $choices = $sizes->map(fn ($s) => trim($s['name']) . ((float) $s['price'] > $base ? ' +' . number_format((float) $s['price'] - $base, 2, '.', '') : ''))->implode(', ');
                    $options = MenuItem::parseOptions('Size (choose 1): ' . $choices);
                } elseif ($sizes->count() === 1 && $price === null) {
                    $price = (float) $sizes[0]['price'];
                }
                $diet = array_values(array_intersect($it['dietary'] ?? [], array_keys(MenuItem::DIETARY)));
                $heat = array_values(array_intersect($diet, array_keys(MenuItem::HEAT)));
                $diet = array_values(array_merge(array_diff($diet, array_keys(MenuItem::HEAT)), array_slice($heat, -1)));
                $item = new MenuItem([
                    'kind' => 'dish',
                    'menu_section_id' => $section->id,
                    'name' => mb_substr($itemName, 0, 120),
                    'description' => ($d = trim((string) ($it['description'] ?? ''))) !== '' ? mb_substr($d, 0, 1000) : null,
                    'price_pence' => $price !== null ? MenuItem::grossFromEntry($r, $price, $rate) : null,
                    'dietary' => $diet,
                    'allergens' => array_values(array_intersect($it['allergens'] ?? [], array_keys(MenuItem::ALLERGENS))),
                    'options' => $options,
                    'vat_rate' => $rate,
                    'course' => 0,
                    'available' => true,
                    'on_menu_page' => true,
                    'takeaway' => $orders,
                ]);
                $item->restaurant_id = $r->id;
                $item->sort = $ii;
                $item->save();
            }
        }
        $m->load('sections.items');
        if ($m->sections->isEmpty()) {
            $m->delete();
            throw new MenuImportError('We couldn’t find any dishes in that file. Try a clearer PDF or photo.');
        }
        return $m;
    }
}

class MenuImportError extends \RuntimeException {}
