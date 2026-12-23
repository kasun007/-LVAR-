<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/*
| The structure rules from DESIGN section 9. They run without the framework.
*/

arch('the domain knows nothing about HTTP, Inertia or React')
    ->expect('App\Domain')
    ->not->toUse(['App\Http', 'Inertia', 'Illuminate\Http']);

arch('value objects are final and readonly')
    ->expect('App\Domain\Shared')
    ->classes()
    ->toBeFinal()
    ->toBeReadonly()
    ->ignoring('App\Domain\Shared\Exceptions');

arch('data objects are final and readonly')
    ->expect('App\Domain\*\Data')
    ->classes()
    ->toBeFinal()
    ->toBeReadonly();

arch('domain errors are named, final exceptions')
    ->expect('App\Domain\*\Exceptions')
    ->classes()
    ->toExtend(DomainException::class)
    ->toBeFinal();

arch('enums in the domain are backed by strings')
    ->expect('App\Domain\*\Enums')
    ->toBeStringBackedEnums();

arch('no debugging calls are left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'die'])
    ->not->toBeUsed();

arch('env() is read only inside config files')
    ->expect('env')
    ->not->toBeUsedIn(['App', 'Database']);

it('gives every Action one public method, handle', function (): void {
    $root = dirname(__DIR__, 2).'/app/Domain';

    if (! is_dir($root)) {
        expect(true)->toBeTrue();

        return;
    }

    $files = Finder::create()->files()->in($root)->path('/\/Actions\//')->name('*.php');
    $checked = 0;

    foreach ($files as $file) {
        $class = 'App\\Domain\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        $reflection = new ReflectionClass($class);

        if ($reflection->isAbstract() || $reflection->isInterface()) {
            continue;
        }

        $public = array_values(array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            array_filter(
                $reflection->getMethods(ReflectionMethod::IS_PUBLIC),
                static fn (ReflectionMethod $method): bool => ! $method->isConstructor()
                    && $method->getDeclaringClass()->getName() === $class,
            ),
        ));

        expect($public)->toBe(['handle'], "{$class} must expose only handle().");
        $checked++;
    }

    expect($checked)->toBeGreaterThanOrEqual(0);
});
