<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Guest profiles: birthday and anniversary (for greetings and offers), and who a merged duplicate became. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $t) {
            $t->date('birthday')->nullable()->after('allergies');
            $t->date('anniversary')->nullable()->after('birthday');
            $t->string('town', 80)->nullable()->after('anniversary');
        });
    }

    public function down(): void
    {
        Schema::table('guests', fn (Blueprint $t) => $t->dropColumn(['birthday', 'anniversary', 'town']));
    }
};
