<?php

namespace App\Policies;

use App\Models\User;

// Vendedor só consulta produtos; só admin cria, altera e remove.
class ProductPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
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
