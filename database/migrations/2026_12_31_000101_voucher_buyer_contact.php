<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The buyer's phone and full address on a gift voucher bought online, as on every other payment.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $t) {
            if (! Schema::hasColumn('vouchers', 'buyer_phone')) {
                $t->string('buyer_phone', 40)->nullable()->after('buyer_email');
                $t->string('buyer_address', 200)->nullable()->after('buyer_phone');
                $t->string('buyer_town', 80)->nullable()->after('buyer_address');
                $t->string('buyer_postcode', 12)->nullable()->after('buyer_town');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $t) {
            $t->dropColumn(['buyer_phone', 'buyer_address', 'buyer_town', 'buyer_postcode']);
        });
    }
};
