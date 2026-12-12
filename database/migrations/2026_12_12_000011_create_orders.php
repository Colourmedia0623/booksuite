<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tables', function (Blueprint $t) {
            $t->string('order_code', 16)->nullable()->unique(); // in the table's QR code
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('token', 48)->unique();
            $t->unsignedSmallInteger('number');            // shown to guests and the kitchen, restarts daily
            $t->string('type', 12);                        // table | collection
            $t->foreignId('table_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email', 190)->nullable();
            $t->dateTime('collect_at')->nullable();        // wall-clock time, like bookings
            $t->string('status', 20)->default('new');     // pending_payment | new | preparing | ready | done | cancelled
            $t->string('pay', 10)->default('online');      // online | later
            $t->string('paid', 10)->nullable();            // paid | refunded
            $t->unsignedInteger('total_pence')->default(0);
            $t->string('notes', 500)->nullable();
            $t->string('stripe_session')->nullable();
            $t->string('stripe_pi')->nullable();
            $t->timestamp('placed_at')->nullable();        // when the kitchen got it
            $t->timestamp('ready_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
            $t->index(['restaurant_id', 'placed_at']);
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('section', 80)->nullable();
            $t->unsignedSmallInteger('qty');
            $t->unsignedInteger('unit_pence');              // dish price plus chosen extras
            $t->json('options')->nullable();                // ["Large", "Halloumi"]
            $t->string('notes', 200)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::table('tables', fn (Blueprint $t) => $t->dropColumn('order_code'));
    }
};
