<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Sorting;

use Attribute;
use BackedEnum;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\InvalidArgumentException;

/**
 * Sortable
 *
 * The value of a `sort` query parameter names only the fields a list can be sorted by, each
 * one once. Blank is no sort at all.
 *
 * @package App\Infrastructure\Http\Api\Sorting
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
final class Sortable extends Constraint
{
    /** @var class-string<BackedEnum> */
    public string $fields;

    /**
     * @param class-string<BackedEnum> $fields The enum of the fields the list can be sorted by.
     * @param string[]|null $groups
     *
     * @throws InvalidArgumentException When the fields are not an enum.
     */
    public function __construct(string $fields, ?array $groups = null, mixed $payload = null)
    {
        if (!is_a($fields, BackedEnum::class, true)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a backed enum of sort fields.', $fields));
        }

        parent::__construct(null, $groups, $payload);

        $this->fields = $fields;
    }
}
