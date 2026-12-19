<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When each item is to be sent: chosen by the customer at checkout, so a gift arrives in time; sub-orders by date. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->date('dispatch_on')->nullable()->after('ship_to'));
        Schema::table('order_parcels', fn (Blueprint $t) => $t->date('dispatch_on')->nullable()->after('service'));
        Schema::table('orders', fn (Blueprint $t) => $t->date('dispatch_on')->nullable()->after('shipping'));
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('dispatch_on'));
        Schema::table('order_parcels', fn (Blueprint $t) => $t->dropColumn('dispatch_on'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('dispatch_on'));
    }
};
