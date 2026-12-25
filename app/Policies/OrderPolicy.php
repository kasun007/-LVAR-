<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Who can see or change orders in the admin area. One admin role with
 * full access, until the client asks for more (REQUIREMENTS section 10).
 */
final class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /** A customer sees only their own orders; an admin sees all (PAGE-6). */
    public function view(User $user, ?Order $order = null): bool
    {
        return $user->isAdmin() || ($order !== null && $order->user_id === $user->id);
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
