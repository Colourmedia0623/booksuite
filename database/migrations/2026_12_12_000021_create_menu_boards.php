<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_boards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('token', 48)->unique();      // the private link each screen opens
            $t->string('template', 20)->default('chalk');
            $t->string('orientation', 10)->default('landscape'); // landscape | portrait
            $t->json('screens');                    // [{mode, title, sections: [ids], columns}]
            $t->json('style')->nullable();           // colours, fonts and display options
            $t->json('promo')->nullable();           // featured menu item ids
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_boards');
    }
};
