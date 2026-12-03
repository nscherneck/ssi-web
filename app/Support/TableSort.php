<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Remembers each user's last sort for each table (table_sorts, one row per user and table),
 * so a table opened again without ?sort= comes back sorted the way they left it, on any
 * device. Sort and dir in the URL always win, and are saved as the new choice.
 *
 *   $input = TableSort::remember('customers', $request->only(['q', 'sort', 'dir']), array_keys(self::SORTS));
 *
 * Give it the query values and the table's sort keys; it returns the values with the saved
 * sort filled in when the URL has neither sort nor dir. The controller validates them as before.
 */
class TableSort
{
    public static function remember(string $table, array $input, array $sortKeys): array
    {
        $userId = Auth::id();
        if (! $userId) {
            return $input;
        }

        $sort = isset($input['sort']) && is_string($input['sort']) && $input['sort'] !== '' ? $input['sort'] : null;
        $dir = isset($input['dir']) && in_array($input['dir'], ['asc', 'desc'], true) ? $input['dir'] : null;

        // Sort in the URL: use it, and save it if it changed.
        if ($sort !== null) {
            if (in_array($sort, $sortKeys, true)) {
                static::save($userId, $table, $sort, $dir);
            }

            return $input;
        }

        // No sort and no dir in the URL: use the saved sort, if it is still one of the table's.
        if (! isset($input['dir']) || $input['dir'] === '') {
            $saved = DB::table('table_sorts')->where('user_id', $userId)->where('table_key', $table)->first();
            if ($saved && in_array($saved->sort, $sortKeys, true)) {
                $input['sort'] = $saved->sort;
                if ($saved->dir !== null) {
                    $input['dir'] = $saved->dir;
                }
            }
        }

        return $input;
    }

    protected static function save(int $userId, string $table, string $sort, ?string $dir): void
    {
        $where = ['user_id' => $userId, 'table_key' => $table];
        $saved = DB::table('table_sorts')->where($where)->first();
        if ($saved && $saved->sort === $sort && $saved->dir === $dir) {
            return;
        }

        $now = now();
        if ($saved) {
            DB::table('table_sorts')->where('id', $saved->id)->update(['sort' => $sort, 'dir' => $dir, 'updated_at' => $now]);
        } else {
            DB::table('table_sorts')->insertOrIgnore($where + ['sort' => $sort, 'dir' => $dir, 'created_at' => $now, 'updated_at' => $now]);
        }
    }
}
