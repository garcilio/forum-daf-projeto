<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\JsonApi\Identity;

use App\Application\Identity\UserResource;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Infrastructure\JsonApi\Identity\UsersCollection;
use IteratorAggregate;
use ReflectionClass;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceCollection;

arch('it is immutable')
    ->expect(UsersCollection::class)
    ->toBeFinal()
    ->toBeReadonly();

it('is a collection of resources of the type users', function () {
    $attributes = (new ReflectionClass(UsersCollection::class))->getAttributes(AsResourceCollection::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->type())->toBe('users');
});

it('iterates the resources of the page', function () {
    $alice = new UserResource('0192f0c0-0000-7000-8000-000000000001', 'Alice');
    $bob = new UserResource('0192f0c0-0000-7000-8000-000000000002', 'Bob');
    $collection = new UsersCollection(new Page([$alice, $bob], new Pagination(1, 20, 2)));

    expect($collection)->toBeInstanceOf(IteratorAggregate::class)
        ->and(iterator_to_array($collection))->toBe([$alice, $bob]);
});

it('iterates nothing for an empty page', function () {
    $collection = new UsersCollection(new Page([], new Pagination(1, 20, 0)));

    expect(iterator_to_array($collection))->toBe([]);
});

it('does not carry the pagination, which changes with every page and is added to the document', function () {
    $methods = array_map(
        static fn ($method): string => $method->getName(),
        (new ReflectionClass(UsersCollection::class))->getMethods(),
    );

    expect($methods)->not->toContain('meta')
        ->and($methods)->not->toContain('links')
        ->and($methods)->not->toContain('documentMeta')
        ->and($methods)->not->toContain('documentLinks');
});