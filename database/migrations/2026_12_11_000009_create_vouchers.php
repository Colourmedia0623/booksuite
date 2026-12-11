<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('code', 20)->unique();      // what the guest reads out: ABCD-EFGH
            $t->string('token', 48)->unique();     // the private link to the voucher page
            $t->string('title', 120)->nullable();  // an experience, e.g. "Afternoon tea for two"
            $t->unsignedInteger('value_pence');
            $t->unsignedInteger('balance_pence');
            $t->string('status', 20)->default('pending_payment'); // pending_payment | active | used | expired | cancelled
            $t->string('buyer_name', 120);
            $t->string('buyer_email', 190)->nullable();
            $t->string('recipient_name', 120)->nullable();
            $t->string('recipient_email', 190)->nullable();
            $t->string('message', 500)->nullable();
            $t->date('send_on')->nullable();        // email it to the recipient on this day
            $t->timestamp('sent_at')->nullable();
            $t->date('expires_on');
            $t->string('paid_by', 20)->default('online'); // online | card | cash | free
            $t->string('stripe_session')->nullable();
            $t->string('stripe_pi')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
        });
        Schema::create('voucher_redemptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('amount_pence');
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note', 200)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_redemptions');
        Schema::dropIfExists('vouchers');
    }
};
