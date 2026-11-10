<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Sorting;

use BackedEnum;
use InvalidArgumentException;

/**
 * InvalidSort
 *
 * The `sort` query parameter is not a list of the fields a list can be sorted by. The message
 * is for the caller of the API, who made the mistake.
 *
 * @package App\Infrastructure\Http\Api\Sorting
 */
final class InvalidSort extends InvalidArgumentException
{
    /** How much of a name the message gives back: the name is whatever the caller sent. */
    private const int NAME_MAX_LENGTH = 30;

    /**
     * Creates the exception for a field that is not named.
     */
    public static function empty(): self
    {
        return new self('The sort has a field with no name.');
    }

    /**
     * Creates the exception for a field the list cannot be sorted by.
     *
     * @param string $name What the caller asked to sort by.
     * @param class-string<BackedEnum> $fields The enum of the fields the list can be sorted by.
     */
    public static function unknown(string $name, string $fields): self
    {
        return new self(sprintf(
            'The list cannot be sorted by "%s". It can be sorted by: %s.',
            mb_strimwidth($name, 0, self::NAME_MAX_LENGTH, '…'),
            implode(', ', array_map(static fn (BackedEnum $field): string => (string) $field->value, $fields::cases())),
        ));
    }

    /**
     * Creates the exception for a field that is in the sort more than once.
     *
     * @param string $name The field.
     */
    public static function twice(string $name): self
    {
        return new self(sprintf('The list cannot be sorted by "%s" twice.', $name));
    }
}
