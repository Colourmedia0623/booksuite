<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlist_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unsignedSmallInteger('party');
            $t->time('from_time')->nullable();
            $t->time('until_time')->nullable();
            $t->string('name', 120);
            $t->string('email', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('notes', 500)->nullable();
            $t->string('status', 20)->default('waiting'); // waiting, offered, booked, removed
            $t->timestamp('offered_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'date', 'status']);
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('title', 120);
            $t->text('description')->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->unsignedSmallInteger('capacity');
            $t->unsignedSmallInteger('max_per_booking')->default(8);
            $t->unsignedInteger('price_pence')->default(0);
            $t->boolean('published')->default(false);
            $t->timestamps();
            $t->index(['restaurant_id', 'starts_at']);
        });
        Schema::table('bookings', function (Blueprint $t) {
            $t->foreignId('event_id')->nullable()->after('table_id')->constrained('events')->nullOnDelete();
            $t->timestamp('thanked_at')->nullable()->after('sms_reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropConstrainedForeignId('event_id');
            $t->dropColumn('thanked_at');
        });
        Schema::dropIfExists('events');
        Schema::dropIfExists('waitlist_entries');
    }
};
