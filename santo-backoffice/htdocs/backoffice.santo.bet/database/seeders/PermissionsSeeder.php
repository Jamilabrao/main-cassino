<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class PermissionsSeeder extends Seeder
{
    public function run()
    {
        // Criar permissões
        Permission::create(['name' => 'view user']);
        Permission::create(['name' => 'view withdraw']);
        Permission::create(['name' => 'view paymenthistory']);
        Permission::create(['name' => 'view gameshistory']);
        Permission::create(['name' => 'view code']);
        Permission::create(['name' => 'view gamesapi']);
        Permission::create(['name' => 'view ggr']);
        Permission::create(['name' => 'view webhook']);
        Permission::create(['name' => 'view gateway']);
        Permission::create(['name' => 'view socialurl']);
        Permission::create(['name' => 'view setting']);
        Permission::create(['name' => 'view gameprovider']);
        Permission::create(['name' => 'view themes']);
        Permission::create(['name' => 'view banners']);
        Permission::create(['name' => 'view category']);
        Permission::create(['name' => 'view logger']);

        // Associar permissões às roles existentes
        $admin = Role::findByName('Admin');
        $admin->givePermissionTo([
            'view user',
            'view withdraw',
            'view paymenthistory',
            'view code',
            'view ggr',
            'view banners',
            'view gamesapi',
            'view socialurl',
            'view setting',
            'view themes',
            'view category'
        ]);

        $superAdmin = Role::findByName('SuperAdmin');
        $superAdmin->givePermissionTo([
            'view user',
            'view withdraw',
            'view paymenthistory',
            'view code',
            'view ggr',
            'view banners',
            'view gamesapi',
            'view socialurl',
            'view setting',
            'view themes',
            'view category',
            'view gateway',
            'view gameprovider'
        ]);

        $dev = Role::findByName('Dev');
        $dev->givePermissionTo(Permission::all());
    }
}
