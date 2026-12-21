<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Bid documents on a job (a job has many). Each row is one file on S3 under
 * customer-data/job_bid_documents/<job id>/, with a description and who added
 * and last edited it.
 *
 * Only CREATES a new table. No foreign keys, like the other new tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_bid_documents', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('job_id')->index();
            $table->string('description')->nullable();
            $table->string('path');
            $table->string('file_name');
            $table->string('ext', 20)->nullable();
            $table->unsignedInteger('added_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_bid_documents');
    }
};
