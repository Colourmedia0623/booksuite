<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rooms & stays: promo codes, special offers (no code needed) and packages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_promos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);                       // shown to guests: "January sale"
            $t->string('code', 30)->nullable();           // null = a special offer that applies by itself
            $t->string('kind', 12)->default('percent');   // percent | amount | free_night
            $t->decimal('value', 8, 2);                   // 15 (%), 20.00 (£ off), 3 (stay 3, pay 2)
            $t->json('type_ids')->nullable();             // null = every room type
            $t->unsignedTinyInteger('min_nights')->default(1);
            $t->date('stay_from')->nullable();
            $t->date('stay_to')->nullable();
            $t->date('book_until')->nullable();
            $t->unsignedInteger('max_uses')->nullable();
            $t->unsignedInteger('uses')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['restaurant_id', 'code']);
        });
        Schema::create('stay_packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);                       // "Dinner, bed & breakfast"
            $t->string('description', 500)->nullable();
            $t->string('photo')->nullable();
            $t->json('type_ids')->nullable();
            $t->json('includes')->nullable();             // {extra_id: qty}
            $t->boolean('breakfast')->default(false);     // adds breakfast where it's extra
            $t->decimal('discount', 5, 2)->default(0);    // % off the whole package
            $t->unsignedTinyInteger('min_nights')->default(1);
            $t->date('stay_from')->nullable();
            $t->date('stay_to')->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::table('stays', function (Blueprint $t) {
            $t->foreignId('promo_id')->nullable()->after('pay_mode')->constrained('stay_promos')->nullOnDelete();
            $t->foreignId('package_id')->nullable()->after('promo_id')->constrained('stay_packages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stays', function (Blueprint $t) {
            $t->dropConstrainedForeignId('package_id');
            $t->dropConstrainedForeignId('promo_id');
        });
        Schema::dropIfExists('stay_packages');
        Schema::dropIfExists('stay_promos');
    }
};
