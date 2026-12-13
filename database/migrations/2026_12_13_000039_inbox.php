<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One inbox for guest messages: website chat, texts, emails; answered by staff or the AI assistant. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel', 10);                    // web | sms | email
            $t->string('contact', 190)->nullable();       // phone or email to reply to
            $t->string('name', 120)->nullable();
            $t->string('token', 40)->unique();            // the web chat's own key
            $t->string('status', 10)->default('open');    // open | closed
            $t->boolean('needs_staff')->default(false);
            $t->boolean('ai_on')->default(true);
            $t->unsignedInteger('unread')->default(0);
            $t->timestamp('last_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'status', 'last_at']);
        });
        Schema::create('conversation_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->string('from', 8);                        // guest | ai | staff
            $t->text('body');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->json('meta')->nullable();                 // links offered, tools used
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversations');
    }
};
