<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Addresses that hard-bounced or complained. BookSuite never emails them again.
        Schema::create('email_suppressions', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('reason', 20); // bounce | complaint
            $t->text('detail')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_suppressions');
    }
};
