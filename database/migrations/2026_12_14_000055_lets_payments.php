<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Holiday lets money: the balance's due date, a refundable damage deposit (per property, held and returned),
 * reminders sent, and how each owner is paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_types', function (Blueprint $t) {
            $t->unsignedInteger('damage_pence')->nullable();               // refundable damage deposit for a stay
        });
        Schema::table('stays', function (Blueprint $t) {
            $t->date('balance_due_on')->nullable();
            $t->timestamp('balance_reminded_at')->nullable();
            $t->unsignedInteger('damage_pence')->default(0);               // the damage deposit asked for
            $t->unsignedInteger('damage_held_pence')->default(0);          // what's been paid and held
            $t->string('damage_status', 12)->nullable();                   // due, held, returned, kept, part
            $t->unsignedInteger('damage_kept_pence')->default(0);
            $t->string('damage_note', 255)->nullable();
            $t->string('damage_pi', 80)->nullable();
        });
        Schema::table('stay_owners', function (Blueprint $t) {
            $t->string('pay_details', 255)->nullable();                    // how they're paid, e.g. bank transfer to their account ending 1234
        });
        Schema::table('stay_owner_payouts', function (Blueprint $t) {
            $t->string('reference', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stay_owner_payouts', fn (Blueprint $t) => $t->dropColumn('reference'));
        Schema::table('stay_owners', fn (Blueprint $t) => $t->dropColumn('pay_details'));
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn(['balance_due_on', 'balance_reminded_at', 'damage_pence', 'damage_held_pence', 'damage_status', 'damage_kept_pence', 'damage_note', 'damage_pi']));
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn('damage_pence'));
    }
};
