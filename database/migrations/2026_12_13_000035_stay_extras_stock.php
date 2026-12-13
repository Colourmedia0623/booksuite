<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Room extras linked to stock: a bottle of champagne booked with a room comes off the same stock the till sells from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_extras', function (Blueprint $t) {
            $t->foreignId('stock_item_id')->nullable()->after('photo')->constrained()->nullOnDelete();
            $t->decimal('stock_qty', 10, 3)->nullable()->after('stock_item_id');   // stock used by one of the extra; null = the product's own size
        });
        Schema::table('stays', function (Blueprint $t) {
            $t->timestamp('stock_taken_at')->nullable()->after('checked_out_at');
        });
    }

    public function down(): void
    {
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn('stock_taken_at'));
        Schema::table('stay_extras', function (Blueprint $t) {
            $t->dropConstrainedForeignId('stock_item_id');
            $t->dropColumn('stock_qty');
        });
    }
};
