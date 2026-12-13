<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('check_items', function (Blueprint $t) {
            $t->foreignId('spa_service_id')->nullable()->after('stock_item_id')->constrained()->nullOnDelete();
            $t->foreignId('spa_appointment_id')->nullable()->after('spa_service_id')->constrained()->nullOnDelete();
        });
        Schema::table('spa_services', function (Blueprint $t) {
            $t->boolean('on_till')->default(true)->after('active');   // can be sold on the till
        });
    }

    public function down(): void
    {
        Schema::table('check_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('spa_appointment_id');
            $t->dropConstrainedForeignId('spa_service_id');
        });
        Schema::table('spa_services', fn (Blueprint $t) => $t->dropColumn('on_till'));
    }
};
