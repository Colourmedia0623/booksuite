<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** One staff list for the whole business: restaurant, hotel and spa. Spa therapists become staff members. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_staff', function (Blueprint $t) {
            $t->string('area', 20)->nullable()->after('job');   // restaurant | kitchen | hotel | housekeeping | spa | office
        });
        Schema::table('spa_resources', function (Blueprint $t) {
            $t->foreignId('pos_staff_id')->nullable()->after('restaurant_id')->constrained('pos_staff')->nullOnDelete();
        });
        // Each therapist already in the spa diary gets a place on the staff list.
        foreach (DB::table('spa_resources')->where('kind', 'staff')->whereNull('pos_staff_id')->get() as $x) {
            $id = DB::table('pos_staff')->insertGetId([
                'restaurant_id' => $x->restaurant_id, 'name' => mb_substr($x->name, 0, 60), 'pin_hash' => '', 'role' => 'staff', 'job' => $x->subtitle ? mb_substr($x->subtitle, 0, 40) : 'Therapist',
                'area' => 'spa', 'active' => $x->active, 'in_tips' => false, 'till' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('spa_resources')->where('id', $x->id)->update(['pos_staff_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('spa_resources', fn (Blueprint $t) => $t->dropConstrainedForeignId('pos_staff_id'));
        Schema::table('pos_staff', fn (Blueprint $t) => $t->dropColumn('area'));
    }
};
