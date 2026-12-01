<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasAnyRole(['Admin', 'SuperAdmin', 'Dev', 'Support']);
    }

    public function view(User $user)
    {
        return $user->hasAnyRole(['Admin', 'SuperAdmin', 'Dev', 'Support']);
    }

    public function create(User $user)
    {
        return $user->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public function update(User $user)
    {
        return $user->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public function delete(User $user)
    {
        return $user->hasRole('Dev');
    }
}
