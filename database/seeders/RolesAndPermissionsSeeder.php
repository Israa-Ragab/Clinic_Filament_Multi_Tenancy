<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;



class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
{
    
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'nurse', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
}
}
