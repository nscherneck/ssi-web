<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Pinned customers, sites and systems for each user (shown on the activity page).
 *
 * This migration ONLY creates the new `pins` table. The rest of the app's schema
 * is not in git, so it does not touch any existing table and adds no foreign keys
 * (the column types of the existing tables are not known for certain). Pins whose
 * user or item has been deleted are ignored and cleaned up by the app instead.
 */
class CreatePinsTable extends Migration
{
    public function up()
    {
        Schema::create('pins', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->index();
            // Short length keeps the unique index under older MySQL index size limits.
            $table->string('pinnable_type', 100);
            $table->unsignedInteger('pinnable_id');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'pinnable_type', 'pinnable_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('pins');
    }
}
