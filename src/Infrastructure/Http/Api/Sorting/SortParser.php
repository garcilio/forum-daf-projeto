<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Sorting;

use App\Application\Shared\Sort;
use App\Application\Shared\SortDirection;
use App\Application\Shared\SortKey;
use BackedEnum;

/**
 * SortParser
 *
 * Reads the `sort` query parameter of a JSON:API list: the names of the fields, separated by
 * commas, the first one first. A field sorts from A to Z, or from Z to A with a minus sign
 * before it: `sort=-name,email`.
 *
 * @package App\Infrastructure\Http\Api\Sorting
 */
final readonly class SortParser
{
    /**
     * Reads the value of the `sort` parameter.
     *
     * @param string $sort The value of the parameter.
     * @param class-string<BackedEnum> $fields The enum of the fields the list can be sorted by.
     *
     * @return Sort What the parameter asks to sort by.
     *
     * @throws InvalidSort When a field has no name, is not one of the fields, or is repeated.
     */
    public static function parse(string $sort, string $fields): Sort
    {
        $keys = [];
        $named = [];

        foreach (explode(',', $sort) as $part) {
            $part = trim($part);
            $direction = str_starts_with($part, '-') ? SortDirection::Descending : SortDirection::Ascending;
            $name = $direction === SortDirection::Descending ? substr($part, 1) : $part;

            if ($name === '') {
                throw InvalidSort::empty();
            }

            $field = $fields::tryFrom($name);
            if ($field === null) {
                throw InvalidSort::unknown($name, $fields);
            }

            if (isset($named[$name])) {
                throw InvalidSort::twice($name);
            }

            $named[$name] = true;
            $keys[] = new SortKey($field, $direction);
        }

        return new Sort(...$keys);
    }

    /**
     * Writes the value of the `sort` parameter that asks for the sort, without spaces.
     *
     * @param Sort $sort What to sort by.
     *
     * @return string The value of the parameter, as in `-name,email`.
     */
    public static function format(Sort $sort): string
    {
        return implode(',', array_map(
            static fn (SortKey $key): string => ($key->direction === SortDirection::Descending ? '-' : '') . $key->field->value,
            $sort->keys(),
        ));
    }
}
