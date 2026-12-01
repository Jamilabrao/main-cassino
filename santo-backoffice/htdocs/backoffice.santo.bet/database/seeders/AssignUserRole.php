<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;

class AssignUserRole extends Seeder
{
    public function run()
    {
        $user1 = User::where('email', 'emmanuel@admin.com')->first();
        $user1->assignRole('SuperAdmin');
    }
}
