<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('note', 200)->nullable(); // e.g. "Served Monday to Friday, 12 till 3"
            $t->boolean('visible')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('menu_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('note', 200)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_section_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->text('description')->nullable();
            $t->unsignedInteger('price_pence')->nullable();
            $t->json('dietary')->nullable();   // vegan, vegetarian, gluten_free, ...
            $t->json('allergens')->nullable(); // the UK's 14 allergens
            $t->json('options')->nullable();   // [{name, min, max, choices: [{name, price_pence}]}]
            $t->unsignedSmallInteger('kcal')->nullable();
            $t->string('photo')->nullable();
            $t->boolean('available')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_sections');
        Schema::dropIfExists('menus');
    }
};
