<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * The photo chosen to show at the top of a system's page.
 *
 * Only ADDS one nullable column; existing rows stay null, which means
 * "use the newest photo". No foreign key: if the chosen photo is deleted
 * the app falls back to the newest photo again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('systems', function (Blueprint $table) {
            $table->unsignedInteger('primary_photo_id')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('systems', function (Blueprint $table) {
            $table->dropColumn('primary_photo_id');
        });
    }
};
