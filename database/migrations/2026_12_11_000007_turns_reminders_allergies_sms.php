<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->timestamp('seated_at')->nullable()->after('status');
            $t->timestamp('guest_confirmed_at')->nullable()->after('sms_reminded_at');
        });
        Schema::table('guests', function (Blueprint $t) {
            $t->string('allergies', 500)->nullable()->after('notes');
        });
        Schema::create('sms_inbound', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->string('from', 40);
            $t->text('body');
            $t->string('action', 20)->default('none');
            $t->timestamps();
            $t->index('from');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_inbound');
        Schema::table('guests', fn (Blueprint $t) => $t->dropColumn('allergies'));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['seated_at', 'guest_confirmed_at']));
    }
};
