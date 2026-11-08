<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use ReflectionClass;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Lists the fully qualified names of the classes in App\Application named *Handler.
 *
 * @return array<string, array{class-string}>
 */
function applicationHandlers(): array
{
    $root = dirname(__DIR__, 3) . '/src/Application';
    $handlers = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if (!str_ends_with($file->getFilename(), 'Handler.php')) {
            continue;
        }

        $class = 'App\\Application\\' . str_replace(
            ['/', '.php'],
            ['\\', ''],
            substr($file->getPathname(), strlen($root) + 1),
        );
        $handlers[$class] = [$class];
    }

    return $handlers;
}

it('finds the application handlers', function () {
    expect(applicationHandlers())->not->toBeEmpty();
});

it('is invokable', function (string $handler) {
    $class = new ReflectionClass($handler);

    expect($class->hasMethod('__invoke'))
            ->toBeTrue($handler . ' does not implement __invoke so that it can be used as transactional operation')
        ->and($class->getMethod('__invoke')->isPublic())
        ->toBeTrue("$handler::__invoke() should be public");
})->with(applicationHandlers());

it('keeps its dependencies immutable', function (string $handler) {
    $properties = (new ReflectionClass($handler))->getProperties();

    expect($properties)->not->toBeEmpty();

    foreach ($properties as $property) {
        expect($property->isReadOnly())->toBeTrue("$handler::\${$property->getName()} should be readonly");
    }
})->with(applicationHandlers());
