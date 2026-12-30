<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Running holiday lets: a key safe code for each booking (on places with a key safe), the guest agreeing to the
 * rental terms, and jobs that owners or staff report for a property.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_types', fn (Blueprint $t) => $t->boolean('key_safe')->default(false));
        Schema::table('stays', function (Blueprint $t) {
            $t->string('key_code', 12)->nullable();
            $t->timestamp('agreed_at')->nullable();
            $t->string('agreed_name', 120)->nullable();
        });
        Schema::create('stay_jobs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stay_type_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('stay_owner_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title', 120);
            $t->text('body')->nullable();
            $t->string('urgency', 10)->default('soon');   // now | soon | when
            $t->string('status', 10)->default('open');    // open | doing | done
            $t->text('reply')->nullable();
            $t->timestamp('done_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stay_jobs');
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn(['key_code', 'agreed_at', 'agreed_name']));
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn('key_safe'));
    }
};
