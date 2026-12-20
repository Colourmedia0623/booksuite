<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The heading for each step of a step-by-step hamper shop (1 basket, 2 fill it, 3 ribbon and card, 4 basket). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->json('step_texts')->nullable()->after('basket_first'));
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn('step_texts'));
    }
};
