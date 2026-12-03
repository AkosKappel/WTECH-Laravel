<?php

namespace App\Policies;

use App\Models\Smartphone;
use App\Models\User;

class SmartphonePolicy
{
    public function create(User $user)
    {
        return $user->isAdmin() || $user->isDemoAdmin();
    }

    public function update(User $user, Smartphone $smartphone)
    {
        // demo admins only touch their own demo products, never the shop's
        return $user->isAdmin() || ($user->isDemoAdmin() && $smartphone->demo_owner_id === $user->id);
    }

    public function delete(User $user, Smartphone $smartphone)
    {
        return $this->update($user, $smartphone);
    }
}
