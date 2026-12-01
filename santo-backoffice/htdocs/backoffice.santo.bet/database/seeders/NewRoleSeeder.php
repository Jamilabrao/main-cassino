<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class NewRoleSeeder extends Seeder
{
    public function run()
    {
        Role::create(['name' => 'Support']);

        $support = Role::findByName('Support');
        $support->givePermissionTo([
            'view user',
            'view withdraw',
            'view paymenthistory',
            'view socialurl',
            'view setting',
        ]);
    }
}
