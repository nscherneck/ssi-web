<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contractors, contacts, job categories and jobs.
 *
 * Only CREATES new tables; nothing existing is changed. Jobs live in `site_jobs`
 * because `jobs` is the name Laravel uses for its queue table.
 *
 * Contractors, contacts and job categories get a five-digit number (00001, 00002...)
 * given when they are saved; contractors and contacts use it in their URL.
 *
 * No foreign keys, like the other new tables: the app checks links before deleting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contractors', function (Blueprint $table) {
            $table->increments('id');
            $table->char('number', 5)->unique();
            $table->string('name');
            $table->string('address1')->nullable();
            $table->string('address2')->nullable();
            $table->string('city')->nullable();
            $table->unsignedInteger('state_id')->nullable();
            $table->string('zip', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('web')->nullable();
            $table->unsignedInteger('added_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->increments('id');
            $table->char('number', 5)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('address1')->nullable();
            $table->string('address2')->nullable();
            $table->string('city')->nullable();
            $table->unsignedInteger('state_id')->nullable();
            $table->string('zip', 20)->nullable();
            $table->string('mobile_phone', 30)->nullable();
            $table->string('office_phone', 30)->nullable();
            $table->string('email1')->nullable();
            $table->string('email2')->nullable();
            $table->string('web')->nullable();
            $table->unsignedInteger('added_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // Which contractors, customers, sites and work orders each contact belongs to.
        Schema::create('contactables', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('contact_id');
            $table->string('contactable_type', 50);
            $table->unsignedInteger('contactable_id');
            $table->timestamps();
            $table->unique(['contact_id', 'contactable_type', 'contactable_id']);
            $table->index(['contactable_type', 'contactable_id']);
        });

        Schema::create('job_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->char('number', 5)->unique();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('site_jobs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('job_number', 50)->unique();
            $table->unsignedInteger('site_id')->index();
            $table->unsignedInteger('system_id')->nullable()->index();
            $table->unsignedInteger('contractor_id')->nullable()->index();
            $table->string('status', 20)->default('Open')->index();
            $table->text('scope')->nullable();
            $table->unsignedInteger('added_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('site_job_categories', function (Blueprint $table) {
            $table->unsignedInteger('site_job_id');
            $table->unsignedInteger('job_category_id')->index();
            $table->primary(['site_job_id', 'job_category_id']);
        });
    }

    public function down(): void
    {
        foreach (['site_job_categories', 'site_jobs', 'job_categories', 'contactables', 'contacts', 'contractors'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
