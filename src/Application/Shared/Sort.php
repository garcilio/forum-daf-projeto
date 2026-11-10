<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Shared;

use ArrayIterator;
use BackedEnum;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;

/**
 * Sort
 *
 * The order of a list: the keys it is sorted by, the first one first. Items that are the same
 * for every key stay in an order the list decides, so that a page never repeats an item.
 *
 * @implements IteratorAggregate<int, SortKey>
 *
 * @package App\Application\Shared
 */
final readonly class Sort implements IteratorAggregate, Countable
{
    /** @var list<SortKey> */
    private array $keys;

    /**
     * @param SortKey ...$keys What to sort by, the first one first.
     *
     * @throws InvalidArgumentException When a field is in more than one key.
     */
    public function __construct(SortKey ...$keys)
    {
        $seen = [];
        foreach ($keys as $key) {
            $field = $key->field::class . '::' . $key->field->name;
            if (isset($seen[$field])) {
                throw new InvalidArgumentException(sprintf('A list cannot be sorted by "%s" twice.', $key->field->value));
            }
            $seen[$field] = true;
        }

        $this->keys = array_values($keys);
    }

    /**
     * Creates the sort by a single field.
     *
     * @param BackedEnum $field The field to sort by.
     * @param SortDirection $direction The direction to sort in.
     *
     * @return self The sort.
     */
    public static function by(BackedEnum $field, SortDirection $direction = SortDirection::Ascending): self
    {
        return new self(new SortKey($field, $direction));
    }

    /**
     * Returns the keys, the first one first.
     *
     * @return list<SortKey> The keys.
     */
    public function keys(): array
    {
        return $this->keys;
    }

    /**
     * Tells whether the list is sorted by the field, in any direction.
     *
     * @param BackedEnum $field The field to look for.
     *
     * @return bool Whether one of the keys is the field.
     */
    public function has(BackedEnum $field): bool
    {
        foreach ($this->keys as $key) {
            if ($key->field === $field) {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     *
     * @return ArrayIterator<int, SortKey>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->keys);
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return count($this->keys);
    }
}
