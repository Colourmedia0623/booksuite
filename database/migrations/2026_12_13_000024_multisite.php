<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Several tills in one restaurant, and groups (chains) of restaurants under one account. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->json('settings')->nullable();
            $t->timestamps();
        });
        Schema::create('group_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 12)->default('manager'); // owner | manager
            $t->timestamps();
            $t->unique(['group_id', 'user_id']);
        });
        Schema::table('restaurants', function (Blueprint $t) {
            $t->foreignId('group_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::create('tills', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->unsignedInteger('float_pence')->default(0);
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->json('settings')->nullable(); // printers, cash drawer, card machine (later)
            $t->timestamps();
        });
        Schema::table('checks', function (Blueprint $t) {
            $t->foreignId('till_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete(); // the till it was opened on, then the one that closed it
        });
        Schema::table('check_payments', function (Blueprint $t) {
            $t->foreignId('till_id')->nullable()->after('check_id')->constrained()->nullOnDelete();
        });
        Schema::table('z_reports', function (Blueprint $t) {
            $t->foreignId('till_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
            $t->string('note', 255)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['z_reports', 'check_payments', 'checks'] as $tbl) {
            Schema::table($tbl, function (Blueprint $t) {
                $t->dropConstrainedForeignId('till_id');
            });
        }
        Schema::table('z_reports', fn (Blueprint $t) => $t->dropColumn('note'));
        Schema::dropIfExists('tills');
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropConstrainedForeignId('group_id'));
        Schema::dropIfExists('group_user');
        Schema::dropIfExists('groups');
    }
};
