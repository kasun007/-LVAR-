<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ADM-11: only admins reach the admin area, and only after turning on
 * two-factor sign-in (DESIGN section 7). Customers get 403.
 */
final class EnsureAdmin
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->guest(route('login'));
        }

        abort_unless($user->isAdmin(), 403);

        if (config('store.admin_two_factor') && $user->two_factor_confirmed_at === null) {
            return redirect()->route('security.edit')
                ->with('status', 'Turn on two-factor sign-in to use the admin area.');
        }

        return $next($request);
    }
}
