<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Design work and permit tracking on jobs.
 *
 * ADDS only:
 *  - a new table, job_tracking_statuses, holding the Design, Fire Permit and Electrical
 *    Permit statuses (managed on three Admin pages), with a few starting rows;
 *  - four new NULLABLE / defaulted columns on site_jobs: design_work (yes/no, default no),
 *    design_status_id, fire_permit_status_id and electrical_permit_status_id.
 * No existing column or row is changed.
 */
return new class extends Migration
{
    const STARTING = [
        'design' => [['Not Started', 'neutral'], ['In Progress', 'info'], ['In Review', 'warning'], ['Complete', 'success']],
        'fire_permit' => [['Not Required', 'neutral'], ['Needed', 'warning'], ['Applied', 'info'], ['Issued', 'success'], ['Finaled', 'success']],
        'electrical_permit' => [['Not Required', 'neutral'], ['Needed', 'warning'], ['Applied', 'info'], ['Issued', 'success'], ['Finaled', 'success']],
    ];

    public function up(): void
    {
        Schema::create('job_tracking_statuses', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kind', 30);                 // design | fire_permit | electrical_permit
            $table->char('number', 5)->unique();
            $table->string('name', 50);
            $table->string('color', 20)->default('neutral');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['kind', 'name']);
        });

        Schema::table('site_jobs', function (Blueprint $table) {
            $table->boolean('design_work')->default(false);
            $table->unsignedInteger('design_status_id')->nullable()->index();
            $table->unsignedInteger('fire_permit_status_id')->nullable()->index();
            $table->unsignedInteger('electrical_permit_status_id')->nullable()->index();
        });

        $now = now();
        $number = 0;
        foreach (self::STARTING as $kind => $rows) {
            foreach ($rows as $i => $row) {
                DB::table('job_tracking_statuses')->insert([
                    'kind' => $kind,
                    'number' => str_pad((string) ++$number, 5, '0', STR_PAD_LEFT),
                    'name' => $row[0],
                    'color' => $row[1],
                    'sort_order' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('site_jobs', function (Blueprint $table) {
            $table->dropColumn(['design_work', 'design_status_id', 'fire_permit_status_id', 'electrical_permit_status_id']);
        });
        Schema::dropIfExists('job_tracking_statuses');
    }
};
