<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The till: staff PINs, bills, payments, kitchen tickets, cash ups and an audit trail. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->unsignedTinyInteger('vat_rate')->default(20)->after('price_pence'); // 20, 5 or 0
            $t->unsignedTinyInteger('course')->default(0)->after('vat_rate');      // 0 = from section, 1 starters, 2 mains, 3 desserts, 9 drinks
        });
        Schema::create('pos_staff', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 60);
            $t->string('pin_hash');
            $t->string('role', 10)->default('staff'); // staff | manager
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('number');
            $t->foreignId('table_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 80)->nullable();
            $t->unsignedSmallInteger('covers')->default(0);
            $t->string('status', 10)->default('open'); // open | paid | void
            $t->unsignedInteger('discount_pence')->default(0);
            $t->string('discount_note', 120)->nullable();
            $t->unsignedTinyInteger('service_percent')->default(0);
            $t->foreignId('opened_by')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->foreignId('closed_by')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->timestamp('closed_at')->nullable();
            $t->unsignedInteger('z_id')->nullable(); // set when an end-of-day Z report includes it
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
        });
        Schema::create('check_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('check_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->unsignedSmallInteger('qty');
            $t->unsignedInteger('unit_pence');
            $t->unsignedTinyInteger('vat_rate')->default(20);
            $t->unsignedTinyInteger('course')->default(2);
            $t->json('options')->nullable();
            $t->string('notes', 200)->nullable();
            $t->unsignedSmallInteger('seat')->nullable();
            $t->string('status', 10)->default('held'); // held | sent | void
            $t->timestamp('sent_at')->nullable();
            $t->unsignedInteger('ticket_id')->nullable();
            $t->string('void_reason', 120)->nullable();
            $t->foreignId('added_by')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('check_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('check_id')->constrained()->cascadeOnDelete();
            $t->string('method', 12);                 // cash | card | stripe | voucher
            $t->unsignedInteger('amount_pence');      // towards the bill
            $t->unsignedInteger('tip_pence')->default(0);
            $t->unsignedInteger('tendered_pence')->nullable(); // cash handed over
            $t->string('status', 12)->default('done'); // pending | done | failed | refunded
            $t->string('stripe_pi')->nullable();
            $t->foreignId('voucher_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->unsignedInteger('z_id')->nullable();
            $t->timestamps();
        });
        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('check_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('label', 60);              // "T4 · Mains" / "Collection #12"
            $t->unsignedTinyInteger('course')->default(2);
            $t->string('station', 10)->default('kitchen'); // kitchen | bar
            $t->json('lines');                    // [{qty, name, options, notes, seat}]
            $t->string('status', 10)->default('new'); // new | done
            $t->timestamp('done_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
        });
        Schema::create('pos_audit', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->foreignId('check_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 30);
            $t->json('details')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['restaurant_id', 'created_at']);
        });
        Schema::create('z_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->timestamp('from_at')->nullable();
            $t->timestamp('to_at');
            $t->unsignedInteger('float_pence')->default(0);
            $t->unsignedInteger('cash_counted_pence')->nullable();
            $t->json('data');
            $t->foreignId('staff_id')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['z_reports', 'pos_audit', 'tickets', 'check_payments', 'check_items', 'checks', 'pos_staff'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn(['vat_rate', 'course']));
    }
};
