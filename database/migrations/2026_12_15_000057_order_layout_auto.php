<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Takeaway pages now match the booking page's look unless a venue chose otherwise. "Standard" was the only
// value saved before there was a choice, so it becomes "auto"; "modern" (chosen) stays.
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('restaurants')->select('id', 'settings')->get() as $row) {
            $s = json_decode((string) $row->settings, true) ?: [];
            if (($s['order_layout'] ?? null) === 'standard') {
                $s['order_layout'] = 'auto';
                DB::table('restaurants')->where('id', $row->id)->update(['settings' => json_encode($s)]);
            }
        }
    }

    public function down(): void {}
};
