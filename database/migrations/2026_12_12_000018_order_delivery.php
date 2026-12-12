<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('address', 255)->nullable()->after('email');
            $t->string('postcode', 12)->nullable()->after('address');
            $t->string('zone', 60)->nullable()->after('postcode');
            $t->unsignedInteger('delivery_fee_pence')->default(0)->after('total_pence');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn(['address', 'postcode', 'zone', 'delivery_fee_pence']);
        });
    }
};
