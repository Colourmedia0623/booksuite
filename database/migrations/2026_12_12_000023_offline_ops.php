<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Changes made on a till, kiosk or diary while offline, recorded as they're synced so none is applied twice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_ops', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('uid', 60);
            $t->string('kind', 12);                 // till op name | kiosk | booking
            $t->string('local_ref', 40)->nullable(); // the device's own id for a new bill or line
            $t->unsignedBigInteger('real_id')->nullable();
            $t->string('problem', 255)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->unique(['restaurant_id', 'uid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_ops');
    }
};
