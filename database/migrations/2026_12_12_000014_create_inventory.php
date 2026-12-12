<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock for food and drink. Quantities are kept in a base unit (g, ml or each), so a
 * 70cl bottle is 700 ml and a 50 litre keg is 50000 ml; a pint takes 568 ml off it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('contact', 120)->nullable();
            $t->string('email', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('account_no', 60)->nullable();
            $t->string('notes', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('stock_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('category', 30)->default('food'); // food | beer | wine | spirits | soft | hot | other
            $t->string('unit', 4)->default('each');      // g | ml | each
            $t->string('pack_name', 30)->default('each'); // bottle, keg, case, bag, tin…
            $t->decimal('pack_size', 12, 3)->default(1);  // base units in one pack
            $t->unsignedInteger('pack_cost_pence')->default(0);
            $t->decimal('on_hand', 14, 3)->default(0);    // base units
            $t->decimal('par', 14, 3)->nullable();        // alert below this (base units)
            $t->decimal('reorder_packs', 10, 2)->nullable();
            $t->string('code', 60)->nullable();           // supplier code or barcode
            $t->boolean('sell_on_till')->default(false);  // sold as it is, e.g. a bottle to take home
            $t->unsignedInteger('sell_price_pence')->nullable();
            $t->unsignedTinyInteger('sell_vat')->default(20);
            $t->decimal('sell_qty', 12, 3)->nullable();   // base units per sale (default: one pack)
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['restaurant_id', 'category']);
        });
        Schema::create('recipe_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->string('option', 60)->nullable(); // only when this choice is picked, e.g. "Half"
            $t->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 12, 3);            // base units
            $t->timestamps();
        });
        Schema::create('stock_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $t->decimal('change', 14, 3);
            $t->decimal('after', 14, 3)->nullable();
            $t->string('reason', 12); // sale | return | delivery | waste | count | adjust
            $t->string('ref', 40)->nullable();
            $t->string('note', 200)->nullable();
            $t->unsignedInteger('cost_pence')->nullable(); // value of the change
            $t->string('by', 80)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['restaurant_id', 'created_at']);
            $t->index(['stock_item_id', 'created_at']);
        });
        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('number');
            $t->string('status', 10)->default('draft'); // draft | sent | received | cancelled
            $t->date('deliver_on')->nullable();
            $t->string('notes', 500)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->timestamps();
        });
        Schema::create('purchase_order_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $t->decimal('packs', 10, 2);
            $t->unsignedInteger('pack_cost_pence')->default(0);
            $t->decimal('received_packs', 10, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('stock_counts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10)->default('open'); // open | done
            $t->string('area', 30)->nullable();        // category counted, or null for everything
            $t->json('lines')->nullable();             // {stock_item_id: counted base units}
            $t->json('result')->nullable();            // variances when finished
            $t->string('by', 80)->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::table('check_items', function (Blueprint $t) {
            $t->foreignId('stock_item_id')->nullable()->after('menu_item_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('check_items', fn (Blueprint $t) => $t->dropConstrainedForeignId('stock_item_id'));
        foreach (['stock_counts', 'purchase_order_lines', 'purchase_orders', 'stock_moves', 'recipe_lines', 'stock_items', 'suppliers'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
