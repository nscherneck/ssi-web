<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Job documents get a category (Admin > Job Document Categories).
 *
 * Only ADDS things: a new job_document_categories table (seeded with "Bid"), and a new
 * nullable job_document_category_id column on job_bid_documents, which now holds all
 * job documents. Existing documents are left with no category. No foreign keys, like
 * the other new tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_document_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        $now = now();
        DB::table('job_document_categories')->insert(['name' => 'Bid', 'created_at' => $now, 'updated_at' => $now]);

        Schema::table('job_bid_documents', function (Blueprint $table) {
            $table->unsignedInteger('job_document_category_id')->nullable()->index()->after('job_id');
        });
    }

    public function down(): void
    {
        Schema::table('job_bid_documents', function (Blueprint $table) {
            $table->dropColumn('job_document_category_id');
        });
        Schema::dropIfExists('job_document_categories');
    }
};
