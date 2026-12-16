<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Printers and cash drawers: receipt printers for each till, kitchen and bar printers. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('till_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 12);          // receipt | kitchen | bar
            $t->string('name', 80);
            $t->string('connection', 12);    // browser | epson | star
            $t->string('address', 120)->nullable();
            $t->unsignedTinyInteger('width')->default(80);
            $t->boolean('drawer')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
