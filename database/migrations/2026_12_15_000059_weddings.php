<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Weddings (its own module, on the same events engine as Conferencing): a floor plan and seating plan for each event,
 * a guest list the couple keep in their portal, add-ons they can choose, minimums, payment schedules, staff-only
 * notes for the event order (BEO), and payment reminders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('function_bookings', function (Blueprint $t) {
            $t->unsignedInteger('min_spend_pence')->nullable()->after('guests');   // charged at least this much
            $t->unsignedSmallInteger('min_guests')->nullable()->after('min_spend_pence'); // per-person items charged for at least this many
            $t->json('floor')->nullable()->after('timeline');                      // tables and fixtures in the room
            $t->json('beo')->nullable()->after('floor');                           // staff-only notes for each team
            $t->boolean('portal_guests')->default(true)->after('beo');             // the client keeps the guest list and seating
            $t->json('planner')->nullable()->after('portal_guests');               // the couple's own checklist and budget
            $t->string('site_slug', 60)->nullable()->unique()->after('planner');   // their wedding website: /w/{site_slug}
        });
        Schema::table('function_items', function (Blueprint $t) {
            $t->string('internal_notes', 500)->nullable()->after('notes');         // on the event order only, never the proposal
            $t->boolean('by_client')->default(false)->after('internal_notes');     // an add-on the client chose in their portal
        });
        Schema::table('function_extras', function (Blueprint $t) {
            $t->boolean('addon')->default(false)->after('active');                 // clients can add it in their portal
            $t->string('for_types', 120)->nullable()->after('addon');              // e.g. "wedding": offered for these kinds only
        });
        Schema::table('function_spaces', function (Blueprint $t) {
            $t->decimal('width_m', 5, 1)->nullable()->after('layouts');
            $t->decimal('length_m', 5, 1)->nullable()->after('width_m');
            $t->unsignedInteger('min_spend_pence')->default(0)->after('evening_pence');
            $t->json('floors')->nullable()->after('photo');                        // saved floor plans: [{name, items}]
        });
        Schema::table('function_payments', function (Blueprint $t) {
            $t->string('kind', 10)->default('scheduled')->after('label');          // scheduled | extra (paid when they chose)
            $t->json('reminded')->nullable()->after('stripe_session');             // reminder emails sent: {before, due, late}
        });
        Schema::table('conversations', function (Blueprint $t) {
            $t->foreignId('function_booking_id')->nullable()->after('guest_id')->constrained()->nullOnDelete(); // messages from the event portal
        });
        Schema::create('function_guests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('function_booking_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('party', 60)->nullable();          // a group, e.g. University friends
            $t->string('invite', 8)->default('day');      // day | evening
            $t->string('email', 190)->nullable();
            $t->string('address', 300)->nullable();
            $t->string('rsvp', 8)->default('yes');        // yes | no | waiting
            $t->boolean('child')->default(false);
            $t->string('meal', 80)->nullable();           // their menu choice
            $t->string('dietary', 200)->nullable();
            $t->string('table_key', 20)->nullable();      // the table on the floor plan
            $t->unsignedSmallInteger('seat')->nullable();
            $t->string('notes', 200)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->index(['function_booking_id', 'table_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('function_guests');
        Schema::table('conversations', function (Blueprint $t) { $t->dropConstrainedForeignId('function_booking_id'); });
        Schema::table('function_payments', fn (Blueprint $t) => $t->dropColumn(['kind', 'reminded']));
        Schema::table('function_spaces', fn (Blueprint $t) => $t->dropColumn(['width_m', 'length_m', 'min_spend_pence', 'floors']));
        Schema::table('function_extras', fn (Blueprint $t) => $t->dropColumn(['addon', 'for_types']));
        Schema::table('function_items', fn (Blueprint $t) => $t->dropColumn(['internal_notes', 'by_client']));
        Schema::table('function_bookings', fn (Blueprint $t) => $t->dropColumn(['min_spend_pence', 'min_guests', 'floor', 'beo', 'portal_guests', 'planner', 'site_slug']));
    }
};
