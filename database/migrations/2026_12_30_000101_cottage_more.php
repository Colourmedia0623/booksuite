<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Holiday cottages, more: guest reviews of each place (asked for after the stay), arrival details and a house guide
 * shown to guests before they arrive, late-deal offers (only for stays starting within so many days), and extras
 * that only go with places that take dogs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stay_type_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('stay_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('name', 80);
            $t->string('town', 80)->nullable();
            $t->unsignedTinyInteger('rating');
            $t->string('title', 120)->nullable();
            $t->text('body');
            $t->date('stayed_on')->nullable();
            $t->text('reply')->nullable();
            $t->boolean('hidden')->default(false);
            $t->timestamps();
            $t->index(['restaurant_id', 'stay_type_id', 'hidden']);
        });
        Schema::table('stays', fn (Blueprint $t) => $t->timestamp('review_asked_at')->nullable());
        Schema::table('stay_types', function (Blueprint $t) {
            $t->text('arrival_info')->nullable();     // directions, parking, key safe, wifi: shown to the guest a few days before
            $t->json('guide')->nullable();            // the house guide: [{heading, body}]
        });
        Schema::table('stay_promos', fn (Blueprint $t) => $t->unsignedSmallInteger('within_days')->nullable());   // late deals: arrivals within N days
        Schema::table('stay_extras', fn (Blueprint $t) => $t->boolean('pets_only')->default(false));
    }

    public function down(): void
    {
        Schema::table('stay_extras', fn (Blueprint $t) => $t->dropColumn('pets_only'));
        Schema::table('stay_promos', fn (Blueprint $t) => $t->dropColumn('within_days'));
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn(['arrival_info', 'guide']));
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn('review_asked_at'));
        Schema::dropIfExists('stay_reviews');
    }
};
