<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Enums;

/** One admin role with full access, until the client asks for more (REQUIREMENTS section 10). */
enum UserRole: string
{
    case Customer = 'customer';
    case Admin = 'admin';
}
