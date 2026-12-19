<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A customer's address book: the places they send orders and gifts to. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $t->string('label', 40)->nullable();      // "Home", "Mum", "Office"
            $t->string('name', 120);                  // who it's for
            $t->string('address', 200);
            $t->string('town', 80);
            $t->string('postcode', 12);
            $t->string('phone', 40)->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_addresses');
    }
};
