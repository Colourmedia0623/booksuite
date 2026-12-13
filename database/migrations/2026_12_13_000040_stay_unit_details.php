<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Each room's own photos and description, and whether guests may pick their room when booking. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_units', function (Blueprint $t) {
            $t->text('description')->nullable()->after('name');
            $t->json('photos')->nullable()->after('description');
            $t->json('features')->nullable()->after('photos');             // ["Views over the lake", "Roll-top bath"]
            $t->unsignedTinyInteger('sleeps')->nullable()->after('features'); // null = as the room type
            $t->json('beds')->nullable()->after('sleeps');                 // {"king":1,"single":2}
            $t->boolean('family')->default(false)->after('beds');
            $t->boolean('cot')->default(false)->after('family');           // a cot can go in this room
            $t->boolean('dogs')->nullable()->after('cot');                 // null = as the room type
        });
        Schema::table('stay_types', fn (Blueprint $t) => $t->boolean('choose_room')->default(false)->after('pets'));
    }

    public function down(): void
    {
        Schema::table('stay_units', fn (Blueprint $t) => $t->dropColumn(['description', 'photos', 'features', 'sleeps', 'beds', 'family', 'cot', 'dogs']));
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn('choose_room'));
    }
};
