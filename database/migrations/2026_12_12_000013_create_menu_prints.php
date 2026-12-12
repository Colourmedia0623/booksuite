<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_prints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 80);
            $t->string('template', 20);
            $t->json('design');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_prints');
    }
};
