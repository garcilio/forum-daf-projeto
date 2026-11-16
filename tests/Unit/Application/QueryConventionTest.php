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
 * Lists the fully qualified names of the queries in App\Application, the classes named *Query.
 *
 * @return array<string, array{class-string}>
 */
function applicationQueries(): array
{
    $root = dirname(__DIR__, 3) . '/src/Application';
    $queries = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if (!str_ends_with($file->getFilename(), 'Query.php')) {
            continue;
        }

        $class = 'App\\Application\\' . str_replace(
            ['/', '.php'],
            ['\\', ''],
            substr($file->getPathname(), strlen($root) + 1),
        );
        $queries[$class] = [$class];
    }

    return $queries;
}

/**
 * The class that answers a query is named after the use case: ListUsersQuery is answered by ListUsers.
 * The Handler suffix belongs to the commands.
 */
function queryAnswer(string $query): string
{
    return substr($query, 0, -strlen('Query'));
}

it('finds the application queries', function () {
    expect(applicationQueries())->not->toBeEmpty();
});

it('is answered by a class named after the use case', function (string $query) {
    expect(class_exists(queryAnswer($query)))
        ->toBeTrue($query . ' should be answered by ' . queryAnswer($query));
})->with(applicationQueries());

it('is not answered by a handler, which is what a command has', function (string $query) {
    expect(class_exists(queryAnswer($query) . 'Handler'))
        ->toBeFalse(queryAnswer($query) . 'Handler: a query has no handler');
})->with(applicationQueries());

it('is answered by an invokable class', function (string $query) {
    $answer = new ReflectionClass(queryAnswer($query));

    expect($answer->hasMethod('__invoke'))->toBeTrue($answer->getName() . ' does not implement __invoke')
        ->and($answer->getMethod('__invoke')->isPublic())->toBeTrue($answer->getName() . '::__invoke() should be public');
})->with(applicationQueries());

it('is answered by a class that keeps its dependencies immutable', function (string $query) {
    $answer = queryAnswer($query);
    $properties = (new ReflectionClass($answer))->getProperties();

    expect($properties)->not->toBeEmpty();

    foreach ($properties as $property) {
        expect($property->isReadOnly())->toBeTrue("$answer::\${$property->getName()} should be readonly");
    }
})->with(applicationQueries());