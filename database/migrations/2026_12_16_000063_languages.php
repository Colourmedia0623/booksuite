<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Languages: which are live for guests, and the wording that overrides the language files —
 * for everyone (set by BookSuite admin) or for one venue (set by the venue).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $t) {
            $t->string('code', 8)->primary();
            $t->boolean('live')->default(false);        // offered to guests
            $t->timestamps();
        });
        Schema::create('phrases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->nullable()->constrained()->cascadeOnDelete(); // null: everyone
            $t->string('locale', 8);
            $t->char('key_hash', 40);                    // sha1 of the English phrase
            $t->text('key');
            $t->text('text');
            $t->boolean('checked')->default(false);      // a person has checked this translation
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['locale', 'restaurant_id']);
            $t->unique(['restaurant_id', 'locale', 'key_hash']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('locale', 8)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('locale'));
        Schema::dropIfExists('phrases');
        Schema::dropIfExists('languages');
    }
};
