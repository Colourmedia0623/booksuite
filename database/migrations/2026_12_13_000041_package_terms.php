<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Packages as rates: their own terms, and optionally non-refundable and paid in full when booking. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_packages', function (Blueprint $t) {
            $t->text('terms')->nullable()->after('description');
            $t->boolean('nonrefundable')->default(false)->after('terms');
        });
        // Checkout: the guest's address, and who's staying when it's booked for someone else.
        Schema::table('stays', function (Blueprint $t) {
            $t->string('address', 300)->nullable()->after('phone');
            $t->char('country', 2)->nullable()->after('address');
            $t->string('staying_name', 120)->nullable()->after('country');
        });
    }

    public function down(): void
    {
        Schema::table('stay_packages', fn (Blueprint $t) => $t->dropColumn(['terms', 'nonrefundable']));
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn(['address', 'country', 'staying_name']));
    }
};
