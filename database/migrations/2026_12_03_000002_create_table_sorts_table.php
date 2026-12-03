<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each user's last sort for each table (App\Support\TableSort).
 *
 * ONLY creates the new `table_sorts` table. No existing table, column or row is changed.
 * No foreign key, like `pins`: rows of a deleted user are simply never read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_sorts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('table_key', 50);
            $table->string('sort', 50);
            $table->string('dir', 4)->nullable(); // null = the table's default direction for that sort
            $table->timestamps();

            $table->unique(['user_id', 'table_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_sorts');
    }
};
