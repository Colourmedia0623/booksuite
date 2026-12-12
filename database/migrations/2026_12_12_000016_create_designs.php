<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 20); // email | booking | voucher | qrcard | poster
            $t->string('name', 80)->nullable();
            $t->string('template', 30);
            $t->json('style')->nullable();
            $t->json('blocks')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designs');
    }
};
