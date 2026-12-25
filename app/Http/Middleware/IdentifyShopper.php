<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every visitor a random guest token in an encrypted, HTTP-only
 * cookie that lasts 60 days, so their bag and wishlist survive a closed
 * browser (BAG-5, DESIGN section 5).
 */
final class IdentifyShopper
{
    public const string COOKIE = 'shopper';

    public const string ATTRIBUTE = 'shopper.guest_token';

    private const int DAYS = 60;

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || strlen($token) !== 40) {
            $token = Str::random(40);
        }

        $request->attributes->set(self::ATTRIBUTE, $token);

        /** @var Response $response */
        $response = $next($request);

        // Refresh the cookie so it lasts 60 days from the last visit.
        $response->headers->setCookie(Cookie::make(self::COOKIE, $token, self::DAYS * 24 * 60, httpOnly: true, sameSite: 'lax'));

        return $response;
    }
}
