<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SecurityPolicy
{
        use HandlesAuthorization;

        public function viewAny(User $user)
        {
            return $user->affiliate;
        }
            public function view(User $user)
        {
            return $user->affiliate;
        }

       public function create(User $user)
        {
            return false;
        }

       public function update(User $user)
        {
            return $user->affiliate;
        }

       public function delete(User $user)
        {
            return false;
        }

}
