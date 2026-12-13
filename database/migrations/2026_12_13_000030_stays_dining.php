<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rooms & stays: tables booked with a stay, room service orders, and extras with a picture and a question. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->foreignId('stay_id')->nullable()->after('guest_id')->constrained()->nullOnDelete();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('stay_id')->nullable()->after('table_id')->constrained()->nullOnDelete();
        });
        Schema::table('stay_charges', function (Blueprint $t) {
            $t->foreignId('order_id')->nullable()->after('check_id')->constrained()->nullOnDelete();
        });
        Schema::table('stay_extras', function (Blueprint $t) {
            $t->string('ask', 80)->nullable()->after('per');      // e.g. "Message for the card"
            $t->string('photo')->nullable()->after('ask');
        });
    }

    public function down(): void
    {
        Schema::table('stay_extras', fn (Blueprint $t) => $t->dropColumn(['ask', 'photo']));
        Schema::table('stay_charges', fn (Blueprint $t) => $t->dropConstrainedForeignId('order_id'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropConstrainedForeignId('stay_id'));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropConstrainedForeignId('stay_id'));
    }
};
