<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shop checkout: discount codes, gift vouchers, loyalty cards and delivery by post on orders, plus what's needed
 * to pack and send them (packed, dispatched, tracking).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_codes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('code', 30);
            $t->string('kind', 12)->default('percent');      // percent | amount | free_post
            $t->unsignedInteger('value')->default(0);          // percent, or pence off
            $t->unsignedInteger('min_spend_pence')->default(0);
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->unsignedInteger('max_uses')->nullable();
            $t->boolean('once_per_customer')->default(false);
            $t->string('applies', 10)->default('all');        // all | shops | takeaway
            $t->json('shop_ids')->nullable();                  // when applies = shops: which ones (empty: every shop)
            $t->unsignedInteger('uses')->default(0);
            $t->boolean('active')->default(true);
            $t->string('note', 200)->nullable();
            $t->timestamps();
            $t->unique(['restaurant_id', 'code']);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('shop_id')->nullable()->after('stay_id')->constrained()->nullOnDelete();
            $t->foreignId('discount_code_id')->nullable()->after('shop_id')->constrained()->nullOnDelete();
            $t->unsignedInteger('discount_pence')->default(0)->after('tip_pence');
            $t->foreignId('loyalty_card_id')->nullable()->after('discount_code_id')->constrained()->nullOnDelete();
            $t->unsignedInteger('member_pence')->default(0)->after('discount_pence');   // loyalty card member discount
            $t->unsignedInteger('points_pence')->default(0)->after('member_pence');     // points spent, as money off
            $t->unsignedInteger('points_used')->default(0)->after('points_pence');
            $t->foreignId('voucher_id')->nullable()->after('loyalty_card_id')->constrained()->nullOnDelete();
            $t->unsignedInteger('voucher_pence')->default(0)->after('points_used');     // paid by gift voucher
            $t->unsignedInteger('post_pence')->default(0)->after('voucher_pence');
            $t->string('town', 80)->nullable()->after('address');
            $t->timestamp('packed_at')->nullable()->after('ready_at');
            $t->timestamp('dispatched_at')->nullable()->after('packed_at');
            $t->string('carrier', 40)->nullable()->after('dispatched_at');
            $t->string('tracking', 80)->nullable()->after('carrier');
        });
        Schema::table('voucher_redemptions', function (Blueprint $t) {
            $t->foreignId('order_id')->nullable()->after('booking_id')->constrained()->nullOnDelete();
        });
        Schema::table('shops', function (Blueprint $t) {
            $t->boolean('collect_on')->default(true)->after('visible');      // collect from the business
            $t->boolean('post_on')->default(false)->after('collect_on');     // send by post, UK-wide
            $t->unsignedInteger('post_pence')->default(395)->after('post_on');
            $t->unsignedInteger('post_free_over_pence')->default(0)->after('post_pence');
            $t->string('post_note', 160)->nullable()->after('post_free_over_pence');   // "Sent in 1–2 working days by Royal Mail"
        });
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn(['collect_on', 'post_on', 'post_pence', 'post_free_over_pence', 'post_note']));
        Schema::table('voucher_redemptions', fn (Blueprint $t) => $t->dropConstrainedForeignId('order_id'));
        Schema::table('orders', function (Blueprint $t) {
            foreach (['shop_id', 'discount_code_id', 'loyalty_card_id', 'voucher_id'] as $c) { $t->dropConstrainedForeignId($c); }
            $t->dropColumn(['discount_pence', 'member_pence', 'points_pence', 'points_used', 'voucher_pence', 'post_pence', 'town', 'packed_at', 'dispatched_at', 'carrier', 'tracking']);
        });
        Schema::dropIfExists('discount_codes');
    }
};
