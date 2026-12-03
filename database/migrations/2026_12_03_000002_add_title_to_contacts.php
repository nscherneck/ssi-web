<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A job title on contacts (e.g. "Facilities Manager").
 *
 * ADDS only one new NULLABLE column: contacts.title. No existing column or row is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('title', 100)->nullable()->after('last_name');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
