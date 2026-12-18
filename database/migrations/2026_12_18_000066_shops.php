<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Online shops: a business can run several, apart from its takeaway (e.g. "Deli shop" and "Hampers"). Each is
 * made of product collections and has its own page, basket and checkout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('slug', 60);
            $t->string('intro', 300)->nullable();
            $t->json('collections')->nullable(); // collection ids, in the order of the tabs
            $t->boolean('visible')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['restaurant_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shops');
    }
};
