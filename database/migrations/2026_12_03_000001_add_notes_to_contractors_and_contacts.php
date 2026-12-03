<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notes on contractors and contacts, and a fax number on contacts.
 *
 * ADDS only three new NULLABLE columns: contractors.notes, contacts.notes and contacts.fax.
 * No existing column or row is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contractors', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('web');
        });
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('fax', 30)->nullable()->after('office_phone');
            $table->text('notes')->nullable()->after('web');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['fax', 'notes']);
        });
        Schema::table('contractors', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
