<?php

declare(strict_types=1);

use App\Domain\Bag\Exceptions\InsufficientStock;
use App\Domain\Bag\Exceptions\ProductUnavailable;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\IdentifyShopper;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['sidebar_state']);

        $middleware->alias(['admin' => EnsureAdmin::class]);

        // PayHere's notifications are protected by their signature instead.
        $middleware->preventRequestForgery(except: ['webhooks/payhere']);

        $middleware->web(append: [
            IdentifyShopper::class,
            SecurityHeaders::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A plain page with a link home and a reference number, outside
        // debug mode (DESIGN section 8). The reference is in the log.
        $exceptions->respond(function (Symfony\Component\HttpFoundation\Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if (config('app.debug') || $request->expectsJson() || ! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            $reference = $status >= 500 ? strtoupper(Illuminate\Support\Str::random(8)) : null;

            if ($reference !== null) {
                Illuminate\Support\Facades\Log::error('Server error shown to a shopper', ['reference' => $reference, 'exception' => $exception::class]);
            }

            return Inertia\Inertia::render('error', ['status' => $status, 'reference' => $reference])
                ->toResponse($request)
                ->setStatusCode($status);
        });

        // Named domain errors become a plain message for the shopper
        // (DESIGN section 8), shown on the page they came from.
        $exceptions->render(function (InsufficientStock|ProductUnavailable $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            Inertia\Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        });
    })->create();
