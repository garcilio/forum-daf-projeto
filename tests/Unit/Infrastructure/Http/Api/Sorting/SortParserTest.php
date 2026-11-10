<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api\Sorting;

use App\Application\Identity\ListUsers\UserSortField;
use App\Application\Shared\Sort;
use App\Application\Shared\SortDirection;
use App\Application\Shared\SortKey;
use App\Infrastructure\Http\Api\Sorting\InvalidSort;
use App\Infrastructure\Http\Api\Sorting\SortParser;
use InvalidArgumentException;

it('reads a field as sorted from A to Z', function () {
    $sort = SortParser::parse('name', UserSortField::class);

    expect($sort->keys())->toHaveCount(1)
        ->and($sort->keys()[0]->field)->toBe(UserSortField::Name)
        ->and($sort->keys()[0]->direction)->toBe(SortDirection::Ascending);
});

it('reads a minus sign before a field as sorted from Z to A', function () {
    $sort = SortParser::parse('-email', UserSortField::class);

    expect($sort->keys()[0]->field)->toBe(UserSortField::Email)
        ->and($sort->keys()[0]->direction)->toBe(SortDirection::Descending);
});

it('reads the fields in the order they come', function () {
    $sort = SortParser::parse('-email,name', UserSortField::class);

    expect(count($sort))->toBe(2)
        ->and($sort->keys()[0]->field)->toBe(UserSortField::Email)
        ->and($sort->keys()[0]->direction)->toBe(SortDirection::Descending)
        ->and($sort->keys()[1]->field)->toBe(UserSortField::Name)
        ->and($sort->keys()[1]->direction)->toBe(SortDirection::Ascending);
});

it('does not mind the spaces around a field', function () {
    $sort = SortParser::parse('  -name , email ', UserSortField::class);

    expect(SortParser::format($sort))->toBe('-name,email');
});

it('refuses a field the list cannot be sorted by, and says which are', function (string $value, string $name) {
    $parse = fn () => SortParser::parse($value, UserSortField::class);

    expect($parse)->toThrow(InvalidSort::class, sprintf('The list cannot be sorted by "%s". It can be sorted by: name, email.', $name));
})->with([
    'a field that is not there' => ['password', 'password'],
    'a field that is not there, descending' => ['-password', 'password'],
    'a field with another case' => ['Name', 'Name'],
    'a field of the list after a good one' => ['name,age', 'age'],
    'a plus sign' => ['+name', '+name'],
    'a sign in the middle' => ['na-me', 'na-me'],
    'two minus signs' => ['--name', '-name'],
]);

it('refuses a field with no name', function (string $value) {
    expect(fn () => SortParser::parse($value, UserSortField::class))
        ->toThrow(InvalidSort::class, 'The sort has a field with no name.');
})->with([
    'nothing' => [''],
    'a minus sign alone' => ['-'],
    'a comma at the end' => ['name,'],
    'a comma at the start' => [',name'],
    'two commas' => ['name,,email'],
    'a minus sign alone in the middle' => ['name,-,email'],
]);

it('refuses a field that is repeated, whatever the direction', function (string $value) {
    expect(fn () => SortParser::parse($value, UserSortField::class))
        ->toThrow(InvalidSort::class, 'The list cannot be sorted by "name" twice.');
})->with(['name,name', 'name,-name', '-name,email,name']);

it('does not give back all of a long name it refuses', function () {
    $parse = fn () => SortParser::parse(str_repeat('x', 500), UserSortField::class);

    expect($parse)->toThrow(InvalidSort::class, str_repeat('x', 29) . '…')
        ->and(fn () => SortParser::parse(str_repeat('x', 500), UserSortField::class))
        ->not->toThrow(InvalidSort::class, str_repeat('x', 31));
});

it('is an invalid argument', function () {
    expect(fn () => SortParser::parse('nope', UserSortField::class))->toThrow(InvalidArgumentException::class);
});

it('writes the sort as the parameter that asks for it, without spaces', function (Sort $sort, string $expected) {
    expect(SortParser::format($sort))->toBe($expected);
})->with([
    'a field' => [Sort::by(UserSortField::Name), 'name'],
    'a field, descending' => [Sort::by(UserSortField::Email, SortDirection::Descending), '-email'],
    'two fields' => [
        new Sort(new SortKey(UserSortField::Email, SortDirection::Descending), new SortKey(UserSortField::Name)),
        '-email,name',
    ],
    'no field' => [new Sort(), ''],
]);

it('writes what it reads', function (string $value) {
    expect(SortParser::format(SortParser::parse($value, UserSortField::class)))->toBe($value);
})->with(['name', '-name', 'email', '-email,name', 'name,-email']);