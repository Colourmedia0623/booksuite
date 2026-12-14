<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Holiday cottages and agencies: owners and their commission, a property's place and size,
 * short-break rules (departure days, fixed breaks, gap fill, seasonal arrival days), and payouts to owners.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_owners', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('email', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('address', 255)->nullable();
            $t->decimal('commission_pct', 5, 2)->nullable();       // null: the agency's standard commission
            $t->text('notes')->nullable();
            $t->string('token', 64)->unique();                      // the owner's private link
            $t->boolean('can_block')->default(true);                // owners may block their own dates
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
        Schema::table('stay_types', function (Blueprint $t) {
            $t->foreignId('stay_owner_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
            $t->string('summary', 200)->nullable()->after('description');
            $t->string('area', 80)->nullable();
            $t->string('town', 80)->nullable();
            $t->string('postcode', 12)->nullable();
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->unsignedTinyInteger('bedrooms')->nullable();
            $t->unsignedTinyInteger('bathrooms')->nullable();
            $t->json('depart_days')->nullable();                   // null = any day
            $t->json('breaks')->nullable();                        // [{name, start (1-7), nights}]
            $t->boolean('breaks_only')->default(false);            // stays must be one of the breaks (or whole weeks)
            $t->boolean('gap_fill')->default(false);               // a stay that exactly fills a gap ignores the rules
            $t->unsignedTinyInteger('gap_min')->default(2);
            $t->decimal('commission_pct', 5, 2)->nullable();       // overrides the owner's
            // The property's own page
            $t->json('highlights')->nullable();                    // short lines: "Wood-burning stove", "Lake views"
            $t->json('sections')->nullable();                      // [{heading, body}]: The cottage, Sleeping, Outside…
            $t->text('house_rules')->nullable();
            $t->json('nearby')->nullable();                        // [{name, distance}]
            $t->string('check_in', 20)->nullable();                // e.g. From 4pm
            $t->string('check_out', 20)->nullable();               // e.g. By 10am
            $t->unsignedTinyInteger('max_dogs')->nullable();       // with pets on: how many dogs
            $t->string('dog_notes', 255)->nullable();              // e.g. Not on beds; enclosed garden
            $t->boolean('smoking')->default(false);
        });
        Schema::table('stay_rates', function (Blueprint $t) {
            $t->json('arrival_days')->nullable();                  // this season's arrival days (e.g. Saturday in summer)
            $t->boolean('breaks_only')->nullable();                // this season: only the set breaks
        });
        Schema::table('stays', function (Blueprint $t) {
            $t->unsignedInteger('commission_pence')->nullable();   // the agency's share, fixed when booked
        });
        // One night's own settings, over the season: a price, the shortest stay starting that night, no arrivals, or closed.
        Schema::create('stay_day_rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_type_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unsignedInteger('price_pence')->nullable();
            $t->unsignedTinyInteger('min_nights')->nullable();
            $t->boolean('no_arrival')->default(false);
            $t->boolean('no_departure')->default(false);
            $t->boolean('closed')->default(false);
            $t->timestamps();
            $t->unique(['stay_type_id', 'date']);
        });
        Schema::create('stay_owner_payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stay_owner_id')->constrained()->cascadeOnDelete();
            $t->date('period_from');
            $t->date('period_to');
            $t->integer('amount_pence');
            $t->date('paid_on')->nullable();
            $t->string('note', 200)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stay_owner_payouts');
        Schema::dropIfExists('stay_day_rates');
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn('commission_pence'));
        Schema::table('stay_rates', fn (Blueprint $t) => $t->dropColumn(['arrival_days', 'breaks_only']));
        Schema::table('stay_types', function (Blueprint $t) {
            $t->dropConstrainedForeignId('stay_owner_id');
            $t->dropColumn(['summary', 'area', 'town', 'postcode', 'lat', 'lng', 'bedrooms', 'bathrooms', 'depart_days', 'breaks', 'breaks_only', 'gap_fill', 'gap_min', 'commission_pct', 'highlights', 'sections', 'house_rules', 'nearby', 'check_in', 'check_out', 'max_dogs', 'dog_notes', 'smoking']);
        });
        Schema::dropIfExists('stay_owners');
    }
};
