<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Work order numbers drop the century: 20261201-0001 becomes 261201-0001.
 *
 * DATA CHANGE, done on purpose: Nathan asked for existing work orders to be
 * renumbered (2026-12-01). It is the one exception to "migrations only add
 * things": it rewrites the `number` of existing rows in site_work_orders (only
 * numbers still in the long form). No table structure changes. Back up the
 * database before running it. Old links (/workorders/20261201-0001) keep working:
 * WorkOrder::resolveRouteBinding maps them to the short number.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('site_work_orders')
            ->whereRaw("number REGEXP '^[0-9]{8}-[0-9]{4}$'")
            ->update(['number' => DB::raw('SUBSTRING(number, 3)')]);
    }

    public function down(): void
    {
        DB::table('site_work_orders')
            ->whereRaw("number REGEXP '^[0-9]{6}-[0-9]{4}$'")
            ->update(['number' => DB::raw("CONCAT('20', number)")]);
    }
};
