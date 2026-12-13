<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Guest emails: one-off campaigns to a segment, and automatic ones (after a stay, birthdays, win-back). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 16)->default('campaign');   // campaign | post_stay | birthday | winback
            $t->string('name', 120);
            $t->string('subject', 160);
            $t->text('body');
            $t->string('button', 40)->nullable();          // "Book a table"
            $t->string('button_url', 300)->nullable();
            $t->json('segment')->nullable();               // GuestSegments filters
            $t->string('status', 12)->default('draft');    // draft | sending | sent | on | off (automatic ones)
            $t->unsignedSmallInteger('delay_days')->default(0); // automatic: days after the stay, before the birthday, since the last visit
            $t->unsignedInteger('sent')->default(0);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::create('campaign_sends', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email', 190);
            $t->string('token', 40)->unique();
            $t->string('ref', 40)->nullable();             // automatic: what it was for ("stay 12", "birthday 2027")
            $t->timestamp('opened_at')->nullable();
            $t->timestamp('clicked_at')->nullable();
            $t->timestamps();
            $t->unique(['campaign_id', 'guest_id', 'ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_sends');
        Schema::dropIfExists('campaigns');
    }
};
