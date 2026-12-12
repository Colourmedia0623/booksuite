<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_blocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('table_id')->constrained()->cascadeOnDelete();
            $t->dateTime('starts_at'); // wall-clock, like bookings
            $t->dateTime('ends_at');
            $t->string('note', 120)->default('');
            $t->string('series', 20)->nullable(); // repeats share one id, to remove them together
            $t->string('by', 80)->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_blocks');
    }
};
