<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Card machines linked to the till (Stripe Terminal, SumUp Solo, Dojo), and each attempt to take a payment on one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_readers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('till_id')->nullable()->constrained()->nullOnDelete();
            $t->string('provider', 10);          // stripe | sumup | dojo
            $t->string('name', 60);
            $t->string('external_id', 100);      // tmr_… | SumUp reader id | Dojo terminal id
            $t->json('meta')->nullable();
            $t->timestamps();
        });
        Schema::create('card_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('check_id')->constrained()->cascadeOnDelete();
            $t->foreignId('till_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('card_reader_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->string('provider', 10);
            $t->unsignedInteger('amount_pence');
            $t->unsignedInteger('tip_pence')->default(0);
            $t->string('status', 14)->default('pending'); // pending | signature | succeeded | failed | cancelled
            $t->string('external_ref', 120)->nullable();
            $t->string('token', 48)->unique();
            $t->string('failure', 255)->nullable();
            $t->json('meta')->nullable();
            $t->foreignId('check_payment_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['provider', 'external_ref']);
        });
        Schema::table('check_payments', function (Blueprint $t) {
            $t->string('provider', 10)->nullable()->after('method');
            $t->string('card_ref', 120)->nullable()->after('provider');
        });
    }

    public function down(): void
    {
        Schema::table('check_payments', fn (Blueprint $t) => $t->dropColumn(['provider', 'card_ref']));
        Schema::dropIfExists('card_attempts');
        Schema::dropIfExists('card_readers');
    }
};
