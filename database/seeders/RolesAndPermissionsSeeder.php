<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = ['super admin', 'admin'];

        collect($roles)->each(function ($role) {
            Role::firstOrCreate([
                'slug' => Str::slug($role, '_'),
            ], [
                'name' => $role,
                'guard_name' => 'api',
            ]);
        });

        // create permissions
        $actions = ["index", "store", "update", "show", 'destroy'];

        $permissions = [
            "settings" => ["index"],
            "settings_general" => ["index", "update"],
            'users' => $actions,
            "companies" => [...$actions, 'export'],
            'roles' => ["index", "store", "update", "duplicate"],
            'references' => ["index", "update", "refresh"],
            'account_types' => [...$actions, 'export','import'],
            "company_groups" => [...$actions, 'export'],
        ];

        foreach ($permissions as $table => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(
                    [
                        'name' => "$table.$action",
                    ],
                    [
                        'group_name' => $table,
                        'guard_name' => "api",
                    ]
                );
            }
        }
    }
}
