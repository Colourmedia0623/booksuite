<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "awaiting_payment" didn't fit. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stays', function (Blueprint $t) {
            $t->string('status', 20)->default('confirmed')->change();
        });
    }

    public function down(): void {}
};
