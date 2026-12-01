<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds View / Create / Edit / Delete permissions for jobs, contractors and contacts,
 * and gives them to the roles that can already do the same thing to systems:
 *
 *   View, Create and Edit -> every role that has "Edit System"
 *   Delete                -> every role that has "Delete System"
 *
 * Only ADDS rows (new permissions and new role grants). Change who has them any time
 * on the Admin > Roles page. Job Categories are managed by anyone with "Admin Dashboard".
 */
return new class extends Migration
{
    const THINGS = ['Job', 'Contractor', 'Contact'];

    public static function grants(): array
    {
        $grants = [];
        foreach (self::THINGS as $thing) {
            $grants['View ' . $thing] = 'Edit System';
            $grants['Create ' . $thing] = 'Edit System';
            $grants['Edit ' . $thing] = 'Edit System';
            $grants['Delete ' . $thing] = 'Delete System';
        }
        return $grants;
    }

    public function up(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (self::grants() as $name => $like) {
            $permission = Permission::findOrCreate($name, 'web');
            $existing = Permission::where('name', $like)->where('guard_name', 'web')->first();
            if (! $existing) {
                continue;
            }
            foreach (Role::all() as $role) {
                if ($role->hasPermissionTo($existing) && ! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }
        }

        $registrar->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys(self::grants()))->where('guard_name', 'web')->get()
            ->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
