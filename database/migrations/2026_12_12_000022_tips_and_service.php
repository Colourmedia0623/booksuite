<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 12.5% is the most common UK service charge, so allow decimals.
        Schema::table('checks', fn (Blueprint $t) => $t->decimal('service_percent', 5, 2)->default(0)->change());

        Schema::create('tips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('amount_pence');
            $t->foreignId('staff_id')->nullable()->constrained('pos_staff')->nullOnDelete(); // a named person; null = the team pot
            $t->string('staff_name', 60)->nullable();          // kept for the record if the person leaves
            $t->string('source', 12)->default('qr');           // qr | email | order | booking
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120)->nullable();
            $t->string('message', 300)->nullable();
            $t->string('status', 20)->default('pending_payment'); // pending_payment | paid | refunded
            $t->string('token', 48)->unique();
            $t->string('stripe_session')->nullable();
            $t->string('stripe_pi')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'status', 'paid_at']);
        });

        // The staff rota: who works when. Tips for a day are shared among the people on shift that day.
        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('staff_id')->constrained('pos_staff')->cascadeOnDelete();
            $t->date('date');
            $t->time('starts');
            $t->time('ends');                                  // before starts = finishes after midnight
            $t->unsignedSmallInteger('break_minutes')->default(0);
            $t->string('note', 80)->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'date']);
        });
        Schema::table('pos_staff', function (Blueprint $t) {
            $t->string('job', 40)->nullable()->after('role');          // e.g. Chef, Server, Bar
            $t->boolean('in_tips')->default(true)->after('active');     // shares in the tips pot
            $t->boolean('till')->default(true)->after('in_tips');       // false = on the rota only, no till PIN
            $t->string('phone', 40)->nullable();
            $t->string('email', 190)->nullable();
            $t->string('emergency_name', 120)->nullable();
            $t->string('emergency_phone', 40)->nullable();
            $t->date('start_date')->nullable();
            $t->unsignedInteger('hourly_pence')->nullable();             // for labour cost on the rota
            $t->text('notes')->nullable();
            $t->json('availability')->nullable();                       // {"1": {"off": true}, "5": {"from": "17:00", "to": "23:00"}}
        });
        // Holidays, sickness and other days someone can't work.
        Schema::create('staff_absences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('staff_id')->constrained('pos_staff')->cascadeOnDelete();
            $t->date('date_from');
            $t->date('date_to');
            $t->string('reason', 20)->default('holiday');               // holiday | sick | unavailable | other
            $t->string('note', 120)->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'date_from', 'date_to']);
        });

        // Each time tips and service charge are shared out: kept as the record the Tipping Act asks for.
        Schema::create('tip_shares', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->date('date_from');
            $t->date('date_to');
            $t->string('method', 10);                          // equal | hours
            $t->unsignedInteger('tips_pence')->default(0);     // team-pot tips
            $t->unsignedInteger('named_pence')->default(0);    // tips to a named person
            $t->unsignedInteger('service_pence')->default(0);  // service charge from till bills
            $t->json('lines');                                 // [{staff_id, name, hours, named, share, total}]
            $t->string('note', 300)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::table('checks', fn (Blueprint $t) => $t->string('pay_token', 48)->nullable()->unique()->after('z_id')); // guest pays by phone
        Schema::table('orders', fn (Blueprint $t) => $t->unsignedInteger('tip_pence')->default(0)->after('total_pence'));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('tip_pence'));
        Schema::table('checks', fn (Blueprint $t) => $t->dropColumn('pay_token'));
        Schema::dropIfExists('tip_shares');
        Schema::dropIfExists('staff_absences');
        Schema::table('pos_staff', fn (Blueprint $t) => $t->dropColumn(['job', 'in_tips', 'till', 'phone', 'email', 'emergency_name', 'emergency_phone', 'start_date', 'hourly_pence', 'notes', 'availability']));
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('tips');
        Schema::table('checks', fn (Blueprint $t) => $t->unsignedTinyInteger('service_percent')->default(0)->change());
    }
};
