<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Shop orders: what's been refunded, and why. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedInteger('refunded_pence')->default(0)->after('voucher_pence');
            $t->string('refund_note', 200)->nullable()->after('refunded_pence');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['refunded_pence', 'refund_note']));
    }
};
