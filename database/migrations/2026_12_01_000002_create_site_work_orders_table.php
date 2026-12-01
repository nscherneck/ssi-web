<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Work orders. Each one belongs to one site; the customer comes from the site.
 *
 * Only CREATES a new table. The old, never-finished `work_orders` table (and its
 * work_order_status / work_order_types / work_order_billing_status lookups) is left
 * exactly as it is: its required columns (assigned technician, type, billing status)
 * don't match this design, and migrations here never change existing tables.
 *
 * No foreign keys, like the other new tables: rows whose site or system is deleted
 * are handled by the app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_work_orders', function (Blueprint $table) {
            $table->increments('id');
            $table->string('number', 13)->unique();          // yyyymmdd-xxxx
            $table->unsignedInteger('site_id')->index();
            $table->unsignedInteger('system_id')->nullable()->index();
            $table->string('category', 30);
            $table->string('status', 20)->default('Open')->index();
            $table->text('scope');
            $table->string('customer_order')->nullable();
            $table->boolean('warranty')->default(false);
            $table->boolean('billed')->default(false);
            $table->boolean('paid')->default(false);
            $table->text('diagnosis')->nullable();
            $table->text('work_performed')->nullable();
            $table->unsignedInteger('added_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_work_orders');
    }
};
