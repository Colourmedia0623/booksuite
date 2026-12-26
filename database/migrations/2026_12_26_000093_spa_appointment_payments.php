<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Leisure bookings paid online: the Stripe Checkout Session, and the payment once made. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spa_appointments', function (Blueprint $t) {
            $t->string('stripe_session')->nullable()->after('paid');
            $t->string('stripe_pi')->nullable()->after('stripe_session');
        });
    }

    public function down(): void
    {
        Schema::table('spa_appointments', fn (Blueprint $t) => $t->dropColumn(['stripe_session', 'stripe_pi']));
    }
};
