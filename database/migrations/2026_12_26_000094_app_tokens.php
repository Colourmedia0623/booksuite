<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sign-ins from the BookSuite staff app: one row per phone or tablet, with its push notification address. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('app_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->char('token_hash', 64)->unique();
            $t->string('device', 120)->nullable();
            $t->string('platform', 20)->nullable();
            $t->boolean('two_step')->default(false);
            $t->string('push_token', 200)->nullable()->index();
            $t->boolean('push_on')->default(true);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_tokens');
    }
};
