<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dispatch by post: working days' notice before the first dispatch day, and days or ranges with no dispatch. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $t) {
            $t->unsignedSmallInteger('dispatch_notice')->default(0);
            $t->json('dispatch_blocks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn(['dispatch_notice', 'dispatch_blocks']));
    }
};
