<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api\Users;

use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Http\Api\Users\UserResource;
use App\Infrastructure\Http\Api\Users\UsersCollection;
use App\Infrastructure\Http\Api\Users\UserWithEmailResource;
use IteratorAggregate;
use ReflectionClass;
use ReflectionObject;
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

/**
 * What a resource shows, as the encoder will see it.
 *
 * @return array<string, mixed>
 */
function collectionValues(object $resource): array
{
    $values = [];
    foreach ((new ReflectionObject($resource))->getProperties() as $property) {
        $values[$property->getName()] = $property->getValue($resource);
    }

    return $values;
}

function collectionPage(UserId $alice, UserId $bob): Page
{
    return new Page([
        new UserView($alice, 'Alice', Email::fromString('alice@example.com')),
        new UserView($bob, 'Bob', Email::fromString('bob@example.com')),
    ], new Pagination(1, 20, 2));
}

it('shows the users of the page as resources without the email address by default', function () {
    $alice = UserId::generate();
    $bob = UserId::generate();
    $collection = new UsersCollection(collectionPage($alice, $bob));
    $resources = iterator_to_array($collection);

    expect($collection)->toBeInstanceOf(IteratorAggregate::class)
        ->and($resources)->toHaveCount(2)
        ->and($resources[0])->toBeInstanceOf(UserResource::class)
        ->and(collectionValues($resources[0]))->toBe(['userId' => $alice->value(), 'name' => 'Alice'])
        ->and(collectionValues($resources[1]))->toBe(['userId' => $bob->value(), 'name' => 'Bob']);
});

it('shows the email addresses to a caller that may see them', function () {
    $alice = UserId::generate();
    $resources = iterator_to_array(new UsersCollection(collectionPage($alice, UserId::generate()), withEmail: true));

    expect($resources[0])->toBeInstanceOf(UserWithEmailResource::class)
        ->and(collectionValues($resources[0]))->toBe([
            'userId' => $alice->value(),
            'name' => 'Alice',
            'email' => 'alice@example.com',
        ]);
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