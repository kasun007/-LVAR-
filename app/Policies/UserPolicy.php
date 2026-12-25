<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Customers in the admin area (ADM-10). */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user): bool
    {
        return $user->isAdmin();
    }

    public function export(User $user): bool
    {
        return $user->isAdmin();
    }
}
