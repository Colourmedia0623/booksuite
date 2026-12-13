<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Guest accounts (password, confirmed email) and memberships: plans, members and their payments. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $t) {
            $t->string('password')->nullable()->after('email');              // hashed; never seen by staff
            $t->timestamp('email_verified_at')->nullable()->after('password');
            $t->timestamp('last_login_at')->nullable()->after('email_verified_at');
            $t->string('address', 300)->nullable()->after('town');
            $t->string('postcode', 20)->nullable()->after('address');
        });
        Schema::create('membership_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->text('description')->nullable();
            $t->json('areas')->nullable();                     // spa, golf, tennis… the plan covers
            $t->string('period', 8)->default('month');         // month | year
            $t->unsignedInteger('price_pence')->default(0);
            $t->unsignedInteger('joining_pence')->default(0);
            $t->unsignedTinyInteger('discount_percent')->default(0);   // off bookings in its areas
            $t->json('free_services')->nullable();             // spa_service ids included free
            $t->unsignedSmallInteger('book_ahead_days')->nullable();   // how far ahead members can book online
            $t->unsignedTinyInteger('dining_discount')->default(0);    // off food & drink on the till
            $t->unsignedSmallInteger('max_members')->nullable();
            $t->boolean('public')->default(true);              // can be joined online
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $t->foreignId('membership_plan_id')->constrained()->cascadeOnDelete();
            $t->string('number', 12);
            $t->string('status', 12)->default('pending');      // pending | active | past_due | lapsed | cancelled
            $t->string('pay_method', 8)->default('card');      // card (automatic) | link (pay by link) | staff (at reception)
            $t->unsignedInteger('price_pence')->default(0);    // per period, as agreed
            $t->date('starts_on')->nullable();
            $t->date('renews_on')->nullable();                 // paid up until
            $t->boolean('auto_renew')->default(true);
            $t->string('stripe_customer')->nullable();
            $t->string('stripe_subscription')->nullable()->index();
            $t->string('stripe_session')->nullable();
            $t->date('reminded_for')->nullable();              // the renewal date a reminder went out for
            $t->timestamp('cancelled_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'status']);
            $t->unique(['restaurant_id', 'number']);
        });
        Schema::create('membership_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->integer('amount_pence');
            $t->string('method', 12);                          // card | cash | bank | stripe | card_auto
            $t->date('covers_from')->nullable();
            $t->date('covers_to')->nullable();
            $t->string('stripe_ref')->nullable()->index();
            $t->string('note', 200)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::table('spa_services', fn (Blueprint $t) => $t->boolean('members_only')->default(false)->after('on_till'));
        Schema::table('spa_appointments', fn (Blueprint $t) => $t->foreignId('membership_id')->nullable()->after('guest_id')->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('spa_appointments', fn (Blueprint $t) => $t->dropConstrainedForeignId('membership_id'));
        Schema::table('spa_services', fn (Blueprint $t) => $t->dropColumn('members_only'));
        Schema::dropIfExists('membership_payments');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
        Schema::table('guests', fn (Blueprint $t) => $t->dropColumn(['password', 'email_verified_at', 'last_login_at', 'address', 'postcode']));
    }
};
