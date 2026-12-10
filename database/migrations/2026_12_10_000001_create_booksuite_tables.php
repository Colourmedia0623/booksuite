<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_admin')->default(false)->after('password');
            $t->string('phone', 40)->nullable()->after('email');
        });

        Schema::create('restaurants', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('timezone')->default('Europe/London');
            $t->string('email')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('address')->nullable();
            $t->string('town')->nullable();
            $t->string('postcode', 12)->nullable();
            $t->string('website')->nullable();
            $t->string('brand_colour', 7)->default('#2e7d32');
            $t->json('settings')->nullable();
            $t->boolean('online_enabled')->default(false);
            $t->string('connect_id')->nullable();
            $t->boolean('connect_ready')->default(false);
            // Laravel Cashier (restaurants are the paying customers).
            $t->string('stripe_id')->nullable()->index();
            $t->string('pm_type')->nullable();
            $t->string('pm_last_four', 4)->nullable();
            $t->timestamp('trial_ends_at')->nullable();
            $t->string('source')->nullable(); // e.g. "gdg" when included with a Green Dining Guide plan.
            $t->boolean('comped')->default(false); // Free access granted by an admin.
            $t->timestamps();
        });

        Schema::create('restaurant_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 20)->default('staff'); // owner | manager | staff
            $t->timestamps();
            $t->unique(['restaurant_id', 'user_id']);
        });

        Schema::create('areas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->unsignedInteger('sort')->default(0);
            $t->unsignedInteger('width')->default(1000);
            $t->unsignedInteger('height')->default(640);
            $t->timestamps();
        });

        Schema::create('tables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 40);
            $t->unsignedSmallInteger('min_covers')->default(1);
            $t->unsignedSmallInteger('max_covers')->default(2);
            $t->boolean('online')->default(true);
            $t->string('shape', 10)->default('rect'); // rect | round
            $t->integer('x')->default(40);
            $t->integer('y')->default(40);
            $t->unsignedInteger('w')->default(80);
            $t->unsignedInteger('h')->default(80);
            $t->smallInteger('rotation')->default(0);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('service_periods', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday'); // 1 = Monday … 7 = Sunday (ISO)
            $t->string('name', 40)->default('');
            $t->time('first_booking');
            $t->time('last_booking');
            $t->timestamps();
            $t->index(['restaurant_id', 'weekday']);
        });

        Schema::create('closures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->time('from_time')->nullable();
            $t->time('until_time')->nullable();
            $t->string('note', 120)->default('');
            $t->timestamps();
            $t->index(['restaurant_id', 'date']);
        });

        Schema::create('guests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 40)->nullable();
            $t->json('tags')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedInteger('visits')->default(0);
            $t->unsignedInteger('no_shows')->default(0);
            $t->unsignedInteger('cancellations')->default(0);
            $t->timestamp('last_visit_at')->nullable();
            $t->boolean('marketing_opt_in')->default(false);
            $t->timestamps();
            $t->index(['restaurant_id', 'email']);
            $t->index(['restaurant_id', 'phone']);
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('table_id')->nullable()->constrained()->nullOnDelete();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->unsignedSmallInteger('party');
            $t->string('status', 20)->default('confirmed');
            $t->string('source', 12)->default('online'); // online | widget | phone | walkin | gdg
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 40)->nullable();
            $t->text('notes')->nullable();
            $t->text('staff_notes')->nullable();
            $t->string('token', 64)->unique();
            $t->unsignedInteger('deposit_pence')->default(0);
            $t->string('paid', 20)->default('');
            $t->string('stripe_session')->nullable();
            $t->string('stripe_pi')->nullable();
            $t->dateTime('hold_until')->nullable();
            $t->timestamp('reminded_at')->nullable();
            $t->timestamp('sms_reminded_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['restaurant_id', 'starts_at']);
            $t->index(['status', 'starts_at']);
        });

        Schema::create('sms_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->string('to', 40);
            $t->string('kind', 20);
            $t->text('body');
            $t->string('status', 20);
            $t->string('provider_id')->nullable();
            $t->string('error')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sms_messages', 'bookings', 'guests', 'closures', 'service_periods', 'tables', 'areas', 'restaurant_user', 'restaurants'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_admin', 'phone']));
    }
};
