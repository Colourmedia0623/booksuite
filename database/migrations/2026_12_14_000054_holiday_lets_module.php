<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Holiday lets is now a module of its own. Venues already using owners or the property search keep it. */
return new class extends Migration
{
    public function up(): void
    {
        $withOwners = DB::table('stay_owners')->distinct()->pluck('restaurant_id')->all();
        foreach (DB::table('restaurants')->get(['id', 'slug', 'features', 'settings']) as $row) {
            $settings = json_decode((string) $row->settings, true) ?: [];
            if (! in_array($row->id, $withOwners) && ($settings['stays_index'] ?? null) !== 'properties') {
                continue;
            }
            $f = json_decode((string) $row->features, true) ?: [];
            $f['on'] = array_values(array_unique(array_merge($f['on'] ?? [], ['lets'])));
            // The demo agency only lets holiday properties: no Accommodation module (rooms, front desk).
            if ($row->slug === 'fell-dale-cottages') {
                $f['on'] = array_values(array_diff($f['on'], ['stays']));
            }
            DB::table('restaurants')->where('id', $row->id)->update(['features' => json_encode($f)]);
        }
    }

    public function down(): void {}
};
