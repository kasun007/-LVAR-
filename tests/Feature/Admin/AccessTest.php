<?php

declare(strict_types=1);

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;

/**
 * Every admin route, read from the route list so new ones are covered
 * without editing this test (DESIGN section 9).
 *
 * @return list<LaravelRoute>
 */
function adminRoutes(): array
{
    return array_values(array_filter(
        Route::getRoutes()->getRoutes(),
        fn (LaravelRoute $route): bool => str_starts_with($route->uri(), 'admin'),
    ));
}

/** A request for a route, with numbers filled in for its parameters. */
function callRoute(LaravelRoute $route): Illuminate\Testing\TestResponse
{
    $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
    $method = strtolower(collect($route->methods())->reject(fn (string $method): bool => $method === 'HEAD')->first());

    return test()->{$method === 'get' ? 'get' : $method}('/'.$uri);
}

it('has admin routes to check', function (): void {
    expect(count(adminRoutes()))->toBeGreaterThan(30);
});

it('puts every admin route behind the admin middleware', function (): void {
    foreach (adminRoutes() as $route) {
        expect(in_array('admin', $route->gatherMiddleware(), true))->toBeTrue("{$route->uri()} lacks the admin middleware");
    }
});

it('ADM-11 sends a visitor to sign in from every admin route', function (): void {
    foreach (adminRoutes() as $route) {
        callRoute($route)->assertRedirect(route('login'));
    }
});

it('ADM-11 refuses a signed-in customer on every admin route', function (): void {
    $this->actingAs(User::factory()->create());

    foreach (adminRoutes() as $route) {
        expect(callRoute($route)->status())->toBe(403, "{$route->methods()[0]} {$route->uri()} let a customer in");
    }
});

it('asks an admin to turn on two-factor sign-in first', function (): void {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($admin)->get('/admin')->assertRedirect(route('security.edit'));
});

it('opens every admin page to an admin with two-factor sign-in', function (): void {
    $this->actingAs(User::factory()->admin()->create());

    $pages = array_filter(adminRoutes(), fn (LaravelRoute $route): bool => in_array('GET', $route->methods(), true) && ! str_contains($route->uri(), '{') && ! str_contains($route->uri(), 'export'));

    foreach ($pages as $route) {
        $this->get('/'.$route->uri())->assertOk();
    }
});

it('never lets a customer make themselves an admin', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Me', 'email' => $user->email, 'role' => 'admin']);

    expect($user->fresh()?->role)->toBe(UserRole::Customer);
});

it('makes an admin only from the command line', function (): void {
    $this->artisan('store:make-admin', ['email' => 'owner@example.com'])
        ->expectsOutputToContain('owner@example.com is now a store admin.')
        ->assertSuccessful();

    expect(User::query()->where('email', 'owner@example.com')->sole()->isAdmin())->toBeTrue();
});

it('refuses to make an admin from something that is not an email', function (): void {
    $this->artisan('store:make-admin', ['email' => 'not-an-email'])->assertFailed();
});

it('asks for the password again before exporting customers', function (): void {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.customers.export'))->assertRedirect(route('password.confirm'));

    $this->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.customers.export'))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=utf-8');
});
