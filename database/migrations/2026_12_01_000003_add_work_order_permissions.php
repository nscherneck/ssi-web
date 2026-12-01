<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds the four work order permissions, and gives them to the roles that can
 * already do the same thing to systems, so nobody has to set them up by hand:
 *
 *   View, Create and Edit Work Order -> every role that has "Edit System"
 *   Delete Work Order                -> every role that has "Delete System"
 *
 * Only ADDS rows (new permissions and new role grants). Change who has them any
 * time on the Admin > Roles page.
 */
return new class extends Migration
{
    const GRANTS = [
        'View Work Order' => 'Edit System',
        'Create Work Order' => 'Edit System',
        'Edit Work Order' => 'Edit System',
        'Delete Work Order' => 'Delete System',
    ];

    public function up(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (self::GRANTS as $name => $like) {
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
        Permission::whereIn('name', array_keys(self::GRANTS))->where('guard_name', 'web')->get()
            ->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
