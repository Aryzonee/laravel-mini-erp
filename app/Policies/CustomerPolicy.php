<?php

namespace App\Policies;

use App\Models\User;

// Vendedor cadastra clientes; só admin altera e remove.
class CustomerPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
