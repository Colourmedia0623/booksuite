<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Spa, golf and leisure was one bolt-on; it is now four modules. Venues that had it keep everything. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('restaurants')->whereNotNull('features')->get(['id', 'features']) as $row) {
            $f = json_decode($row->features, true) ?: [];
            if (in_array('spa', $f['on'] ?? [], true)) {
                $f['on'] = array_values(array_unique(array_merge($f['on'], ['golf', 'facilities', 'activities'])));
                DB::table('restaurants')->where('id', $row->id)->update(['features' => json_encode($f)]);
            }
        }
    }

    public function down(): void {}
};
