<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Spa & treatments: therapists, treatment rooms and facilities; the treatments; and appointments. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spa_resources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 12);                          // staff | room | facility
            $t->string('name', 80);
            $t->string('subtitle', 80)->nullable();          // a therapist's role, a room's note
            $t->unsignedTinyInteger('capacity')->default(1); // a facility (sauna, pool) can take several at once
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->index(['restaurant_id', 'kind']);
        });
        Schema::create('spa_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->string('category', 60)->nullable();
            $t->text('description')->nullable();
            $t->unsignedSmallInteger('duration_min')->default(60);
            $t->unsignedSmallInteger('buffer_min')->default(0);    // clean-down after, before the room or therapist is free
            $t->unsignedInteger('price_pence')->default(0);
            $t->string('colour', 9)->nullable();
            $t->string('needs', 16)->default('staff_room');        // staff_room | staff | facility
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('spa_service_resource', function (Blueprint $t) {
            $t->foreignId('spa_service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('spa_resource_id')->constrained()->cascadeOnDelete();
            $t->primary(['spa_service_id', 'spa_resource_id']);
        });
        Schema::create('spa_appointments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('ref', 10);
            $t->string('token', 40)->unique();
            $t->string('order_ref', 12)->nullable()->index(); // appointments booked together
            $t->foreignId('spa_service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('spa_resources')->nullOnDelete();
            $t->foreignId('room_id')->nullable()->constrained('spa_resources')->nullOnDelete();
            $t->dateTime('starts_at');                        // the venue's wall clock, like table bookings
            $t->dateTime('ends_at');
            $t->dateTime('clear_at');                         // ends_at plus the clean-down time
            $t->string('name', 120);
            $t->string('email', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('stay_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->default('booked');      // booked | arrived | completed | cancelled | no_show
            $t->unsignedInteger('price_pence')->default(0);
            $t->boolean('paid')->default(false);
            $t->boolean('to_room')->default(false);           // charge to the guest's room bill when done
            $t->text('notes')->nullable();
            $t->string('medical', 500)->nullable();           // health notes the therapist must see
            $t->string('source', 20)->default('staff');
            $t->timestamps();
            $t->index(['restaurant_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spa_appointments');
        Schema::dropIfExists('spa_service_resource');
        Schema::dropIfExists('spa_services');
        Schema::dropIfExists('spa_resources');
    }
};
