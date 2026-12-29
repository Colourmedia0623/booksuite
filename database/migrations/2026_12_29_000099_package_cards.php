<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Packages module: what a package card shows on the packages page and the website. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_packages', function (Blueprint $t) {
            $t->string('badge', 20)->nullable()->after('photo');          // best_seller | special_offer | new | limited
            $t->json('lines')->nullable()->after('includes');              // more "what's included" lines: [{icon, text}]
            $t->unsignedInteger('price_pence')->nullable()->after('discount'); // "From" a person, set by hand (null: worked out)
            $t->unsignedInteger('was_pence')->nullable()->after('price_pence'); // the usual price a person, shown crossed out
            $t->boolean('gift')->default(true)->after('was_pence');        // "Buy as a gift voucher"
        });
    }

    public function down(): void
    {
        Schema::table('stay_packages', fn (Blueprint $t) => $t->dropColumn(['badge', 'lines', 'price_pence', 'was_pence', 'gift']));
    }
};
