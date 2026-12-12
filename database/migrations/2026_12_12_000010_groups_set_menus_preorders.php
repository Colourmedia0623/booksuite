<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('email', 190);
            $t->string('phone', 40)->nullable();
            $t->date('date');
            $t->string('time', 5)->nullable();
            $t->unsignedSmallInteger('party');
            $t->string('occasion', 80)->nullable();
            $t->string('budget', 80)->nullable();
            $t->text('message')->nullable();
            $t->string('status', 12)->default('new'); // new | replied | booked | lost
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->json('replies')->nullable();          // [{at, by, text}]
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
        });
        Schema::table('menus', function (Blueprint $t) {
            $t->boolean('is_set')->default(false)->after('visible');      // set menu: one choice from each section
            $t->unsignedInteger('set_price_pence')->nullable()->after('is_set');
        });
        Schema::table('bookings', function (Blueprint $t) {
            $t->foreignId('menu_id')->nullable()->after('event_id')->constrained()->nullOnDelete();
        });
        Schema::table('events', function (Blueprint $t) {
            $t->foreignId('menu_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::create('preorders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('guest', 80);
            $t->json('choices');                   // {section_id: item_id}
            $t->string('notes', 300)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preorders');
        Schema::table('events', fn (Blueprint $t) => $t->dropConstrainedForeignId('menu_id'));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropConstrainedForeignId('menu_id'));
        Schema::table('menus', fn (Blueprint $t) => $t->dropColumn(['is_set', 'set_price_pence']));
        Schema::dropIfExists('enquiries');
    }
};
