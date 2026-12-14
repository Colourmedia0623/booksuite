<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Requests to BookSuite support, raised from the support centre and answered from admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_requests', function (Blueprint $t) {
            $t->id();
            $t->string('ref', 10)->unique();
            $t->string('token', 48)->unique();
            $t->string('name', 120);
            $t->string('email', 190);
            $t->string('venue', 160)->nullable();
            $t->string('topic', 20)->nullable();
            $t->string('priority', 10)->default('normal');   // critical | normal | question
            $t->string('subject', 160);
            $t->text('message');
            $t->string('status', 10)->default('open');      // open | waiting | answered | closed
            $t->json('replies')->nullable();                // [{from: us|them, name, text, at}]
            $t->timestamp('last_reply_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'priority']);
            $t->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_requests');
    }
};
