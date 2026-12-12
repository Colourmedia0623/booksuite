<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Proof of marketing consent: what the guest saw, when, and where. Withdrawals are logged too.
        Schema::create('consents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email', 190)->nullable();
            $t->boolean('given');
            $t->string('wording', 300);
            $t->string('source', 20); // booking | voucher | order | unsubscribe | staff
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['restaurant_id', 'guest_id']);
        });
        // Each restaurant's acceptance of BookSuite's data processing agreement.
        Schema::table('restaurants', function (Blueprint $t) {
            $t->timestamp('dpa_accepted_at')->nullable();
            $t->string('dpa_version', 12)->nullable();
            $t->string('dpa_accepted_by', 190)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropColumn(['dpa_accepted_at', 'dpa_version', 'dpa_accepted_by']));
        Schema::dropIfExists('consents');
    }
};
