<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Channel manager (Channex): links to Channex's rooms and rates, bookings from the booking sites, and changes waiting to be sent. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stay_types', function (Blueprint $t) {
            $t->string('channex_room_type_id', 40)->nullable();
            $t->string('channex_rate_plan_id', 40)->nullable();
        });
        Schema::table('stays', function (Blueprint $t) {
            $t->string('channex_booking_id', 40)->nullable()->index();
            $t->string('channex_room_key', 60)->nullable()->unique();   // booking id : room number, one stay per room booked
            $t->string('ota_name', 40)->nullable();                     // e.g. Booking.com
            $t->string('ota_code', 80)->nullable();                     // the booking site's own reference
        });
        Schema::create('channex_dirty', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stay_type_id')->nullable()->constrained()->cascadeOnDelete();
            $t->date('date_from');
            $t->date('date_to');                                          // last night affected
            $t->timestamp('created_at')->nullable();
            $t->index(['restaurant_id', 'id']);
        });
        Schema::create('channex_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('kind', 20);                                       // setup | ari | booking | error
            $t->string('message', 500);
            $t->timestamp('created_at')->nullable();
            $t->index(['restaurant_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channex_log');
        Schema::dropIfExists('channex_dirty');
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn(['channex_booking_id', 'channex_room_key', 'ota_name', 'ota_code']));
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn(['channex_room_type_id', 'channex_rate_plan_id']));
    }
};
