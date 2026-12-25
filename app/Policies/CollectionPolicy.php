<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Who can see or change collections in the admin area. One admin role with
 * full access, until the client asks for more (REQUIREMENTS section 10).
 */
final class CollectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user): bool
    {
        return $user->isAdmin();
    }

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
