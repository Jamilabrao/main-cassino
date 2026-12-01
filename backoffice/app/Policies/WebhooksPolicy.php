<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class WebhooksPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasRole('Dev');
    }

    public function view(User $user)
    {
        return $user->hasRole('Dev');
    }

    public function create(User $user)
    {
        return $user->hasRole('Dev');
    }

    public function update(User $user)
    {
        return $user->hasRole('Dev');
    }

    public function delete(User $user)
    {
        return $user->hasRole('Dev');
    }
}
