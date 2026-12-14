<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Weddings, conferences and functions: function rooms with their layouts, a catalogue of meals, refreshments,
 * equipment and services, packages, and each function with its items, payment schedule and run of the day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('function_spaces', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->text('description')->nullable();
            $t->json('layouts')->nullable();                    // {theatre: 120, classroom: 60, …} most people in each
            $t->unsignedInteger('day_pence')->default(0);       // room hire
            $t->unsignedInteger('half_day_pence')->default(0);
            $t->unsignedInteger('evening_pence')->default(0);
            $t->string('photo')->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('function_extras', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 12);                             // meal | refreshment | drink | equipment | service
            $t->string('name', 120);
            $t->string('description', 500)->nullable();
            $t->string('unit', 8)->default('person');           // person | item | day | hour
            $t->unsignedInteger('price_pence')->default(0);
            $t->decimal('vat_rate', 5, 2)->default(20);
            $t->string('time', 5)->nullable();                  // usual time, e.g. 10:30 for a morning break
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('function_packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('type', 12)->default('conference');      // conference | wedding | party | other
            $t->text('description')->nullable();
            $t->json('items')->nullable();                      // [{extra_id, qty_per: person|fixed, qty}]
            $t->unsignedInteger('per_person_pence')->nullable(); // one price a head instead of the items' prices
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('function_bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('ref', 10);
            $t->string('token', 48)->unique();                  // the client's proposal link
            $t->string('type', 12)->default('conference');
            $t->string('title', 150);
            $t->string('client_name', 120);
            $t->string('company', 120)->nullable();
            $t->string('email', 190);
            $t->string('phone', 40)->nullable();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date');
            $t->string('starts', 5)->nullable();
            $t->string('ends', 5)->nullable();
            $t->unsignedSmallInteger('guests')->default(0);
            $t->foreignId('function_space_id')->nullable()->constrained()->nullOnDelete();
            $t->string('layout', 12)->nullable();
            $t->string('status', 12)->default('enquiry');       // enquiry | provisional | confirmed | completed | cancelled | lost
            $t->date('hold_until')->nullable();                 // a provisional booking is held until
            $t->text('client_notes')->nullable();               // dietary needs, access, what they asked for
            $t->text('notes')->nullable();                      // staff only
            $t->json('timeline')->nullable();                   // run of the day: [{time, text}]
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->string('accepted_name', 120)->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'date']);
            $t->unique(['restaurant_id', 'ref']);
        });
        Schema::create('function_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('function_booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('function_extra_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 12);                             // room | meal | refreshment | drink | equipment | service | package
            $t->string('name', 150);
            $t->string('time', 5)->nullable();
            $t->decimal('qty', 10, 2)->default(1);
            $t->string('unit', 8)->default('item');
            $t->integer('unit_pence')->default(0);
            $t->decimal('vat_rate', 5, 2)->default(20);
            $t->string('notes', 300)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('function_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('function_booking_id')->constrained()->cascadeOnDelete();
            $t->string('label', 60);
            $t->date('due_on')->nullable();
            $t->unsignedInteger('amount_pence');
            $t->timestamp('paid_at')->nullable();
            $t->string('method', 12)->nullable();
            $t->string('stripe_session')->nullable();
            $t->timestamps();
        });
        Schema::table('enquiries', function (Blueprint $t) {
            $t->string('kind', 12)->nullable()->after('occasion');   // dining | conference | wedding | party
            $t->json('wants')->nullable()->after('kind');            // meals and equipment ticked on the form
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn(['kind', 'wants']));
        foreach (['function_payments', 'function_items', 'function_bookings', 'function_packages', 'function_extras', 'function_spaces'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
