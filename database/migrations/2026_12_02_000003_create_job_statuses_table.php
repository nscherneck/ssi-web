<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Job statuses, managed on Admin > Job Statuses.
 *
 * Only CREATES a new table and adds rows to it. Jobs keep storing their status by name in
 * the existing site_jobs.status column, so nothing on site_jobs changes. Starts with the
 * three statuses jobs used until now (Open, On Hold, Closed), plus any other status a job
 * already has, so every existing job still matches a status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_statuses', function (Blueprint $table) {
            $table->increments('id');
            $table->char('number', 5)->unique();
            $table->string('name', 20)->unique();   // same length as site_jobs.status
            $table->string('color', 20)->default('neutral');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $statuses = [['Open', 'info'], ['On Hold', 'warning'], ['Closed', 'success']];
        foreach (DB::table('site_jobs')->distinct()->pluck('status') as $existing) {
            if ($existing !== null && $existing !== '' && ! in_array($existing, ['Open', 'On Hold', 'Closed'], true)) {
                $statuses[] = [$existing, 'neutral'];
            }
        }

        $now = now();
        foreach ($statuses as $i => $status) {
            DB::table('job_statuses')->insert([
                'number' => str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'name' => $status[0],
                'color' => $status[1],
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('job_statuses');
    }
};
