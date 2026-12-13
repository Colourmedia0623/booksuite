<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accommodation: rooms, cottages, pods and pitches. Types are what guests book (e.g. "Double room");
 * units are the actual rooms or pitches. Stays are guests' bookings, dates as wall-clock dates.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_types', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('kind', 12)->default('room');            // room | cottage | pod | pitch | tent
            $t->text('description')->nullable();
            $t->unsignedTinyInteger('sleeps')->default(2);         // most guests (adults + children)
            $t->unsignedTinyInteger('included')->default(2);       // guests the nightly price covers
            $t->unsignedInteger('extra_guest_pence')->default(0);  // per extra guest per night
            $t->unsignedInteger('price_pence')->default(0);        // a night, outside any season
            $t->unsignedInteger('weekend_pence')->nullable();      // Friday and Saturday nights
            $t->unsignedTinyInteger('min_nights')->default(1);
            $t->unsignedSmallInteger('max_nights')->default(28);
            $t->json('arrival_days')->nullable();                  // e.g. [1,5] Monday and Friday; null = any day
            $t->string('breakfast', 10)->default('none');          // none | included | extra
            $t->unsignedInteger('breakfast_pence')->default(0);    // per guest per morning, when extra
            $t->string('beds', 120)->nullable();
            $t->json('amenities')->nullable();
            $t->json('photos')->nullable();
            $t->boolean('pets')->default(false);
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('stay_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stay_type_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->string('housekeeping', 10)->default('clean');      // clean | dirty | inspect | out (out of order)
            $t->json('ical_imports')->nullable();                  // [{name, url}]
            $t->string('ical_token', 48)->unique();
            $t->timestamp('ical_synced_at')->nullable();
            $t->string('ical_error', 255)->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('stay_rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_type_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);                                // e.g. Summer, Christmas
            $t->date('date_from');
            $t->date('date_to');                                   // last night the price applies
            $t->unsignedInteger('price_pence');
            $t->unsignedInteger('weekend_pence')->nullable();
            $t->unsignedInteger('week_pence')->nullable();         // a full 7 nights
            $t->unsignedTinyInteger('min_nights')->nullable();
            $t->timestamps();
        });
        Schema::create('stay_extras', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('description', 200)->nullable();
            $t->unsignedInteger('price_pence');
            $t->string('per', 12)->default('stay');                // stay | night | guest | guest_night
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('stays', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stay_type_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stay_unit_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->string('token', 48)->unique();
            $t->string('ref', 10);
            $t->string('status', 14)->default('confirmed');        // awaiting_payment | confirmed | checked_in | checked_out | cancelled | no_show | expired
            $t->string('source', 20)->default('online');           // online | phone | walkin | email
            $t->string('name', 120);
            $t->string('email', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->unsignedTinyInteger('adults')->default(2);
            $t->unsignedTinyInteger('children')->default(0);
            $t->date('arrival');
            $t->date('departure');
            $t->string('eta', 20)->nullable();
            $t->unsignedInteger('room_pence')->default(0);         // accommodation
            $t->unsignedInteger('extras_pence')->default(0);
            $t->unsignedInteger('total_pence')->default(0);
            $t->unsignedInteger('deposit_pence')->default(0);      // asked for at booking
            $t->unsignedInteger('paid_pence')->default(0);
            $t->string('pay_mode', 10)->default('arrival');        // deposit | full | guarantee | arrival
            $t->json('extras')->nullable();                        // [{id, name, qty, pence}]
            $t->json('nights')->nullable();                        // [{date, pence}]
            $t->text('requests')->nullable();
            $t->text('notes')->nullable();                         // staff only
            $t->string('stripe_session')->nullable();
            $t->string('stripe_customer')->nullable();
            $t->string('stripe_pm')->nullable();                   // saved card, for a guarantee
            $t->string('cancel_reason', 255)->nullable();
            $t->timestamp('hold_until')->nullable();
            $t->timestamp('checked_in_at')->nullable();
            $t->timestamp('checked_out_at')->nullable();
            $t->timestamp('reminded_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'arrival']);
            $t->index(['restaurant_id', 'status']);
        });
        Schema::create('stay_blocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_unit_id')->constrained()->cascadeOnDelete();
            $t->date('date_from');
            $t->date('date_to');                                   // the day it ends (like a departure)
            $t->string('source', 60)->default('manual');           // manual | ical:<feed name>
            $t->string('uid', 255)->nullable();
            $t->string('summary', 255)->nullable();
            $t->timestamps();
            $t->index(['stay_unit_id', 'date_from']);
        });
        // The folio: everything on a stay's bill besides the room, and payments against it.
        Schema::create('stay_charges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);                                // charge | payment | refund
            $t->string('description', 160);
            $t->integer('amount_pence');
            $t->string('method', 12)->nullable();                  // card | cash | stripe | room (till bill) | card_machine
            $t->foreignId('check_id')->nullable()->constrained()->nullOnDelete();
            $t->string('stripe_pi')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['stay_charges', 'stay_blocks', 'stays', 'stay_extras', 'stay_rates', 'stay_units', 'stay_types'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
