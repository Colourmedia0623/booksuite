<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Loyalty: printed or account cards that collect stamps and/or points, and every stamp or point earned or spent. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->string('code', 16)->unique();               // printed on the card and in the QR code
            $t->string('kind', 10)->default('printed');      // printed | account
            $t->unsignedInteger('stamps')->default(0);
            $t->unsignedInteger('points')->default(0);
            $t->unsignedInteger('lifetime_stamps')->default(0);
            $t->unsignedInteger('lifetime_points')->default(0);
            $t->unsignedInteger('rewards')->default(0);      // rewards used
            $t->string('status', 10)->default('active');     // active | blocked
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'guest_id']);
            $t->index(['restaurant_id', 'last_used_at']);
        });

        Schema::create('loyalty_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('loyalty_card_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);                          // earn | redeem | adjust
            $t->string('source', 10)->nullable();            // till | order | stay | staff
            $t->integer('stamps')->default(0);
            $t->integer('points')->default(0);
            $t->unsignedInteger('pence')->default(0);        // spend that earned it, or the reward's value
            $t->foreignId('check_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('stay_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('pos_staff')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note', 160)->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'created_at']);
            $t->index(['loyalty_card_id', 'id']);
        });

        Schema::table('checks', function (Blueprint $t) {
            $t->foreignId('loyalty_card_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
            $t->json('loyalty_redeem')->nullable()->after('loyalty_card_id');
        });
    }

    public function down(): void
    {
        Schema::table('checks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('loyalty_card_id');
            $t->dropColumn('loyalty_redeem');
        });
        Schema::dropIfExists('loyalty_moves');
        Schema::dropIfExists('loyalty_cards');
    }
};
