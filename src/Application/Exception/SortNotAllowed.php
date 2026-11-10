<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Exception;

use App\QueryParameterException;
use App\StructuredApiException;
use RuntimeException;

/**
 * SortNotAllowed
 *
 * The list offers the field to sort by, but not to this caller. Sorting by a field shows
 * what order its values are in, so a caller cannot sort by what it may not see.
 *
 * @package App\Application\Exception
 */
final class SortNotAllowed extends RuntimeException implements QueryParameterException, StructuredApiException
{
    private const string MESSAGE = 'Sort not allowed';
    private const string DETAILS = 'The list cannot be sorted by "%s" for this caller.';
    private const string CODE = 'sort_not_allowed';
    private const int STATUS_CODE = 400;
    private const string PARAMETER = 'sort';

    /**
     * @param string $field The name the API gives the field.
     */
    private function __construct(private readonly string $field)
    {
        parent::__construct(self::MESSAGE);
    }

    /**
     * Creates the exception for a field the caller may not sort by.
     *
     * @param string $field The name the API gives the field.
     *
     * @return self The exception.
     */
    public static function by(string $field): self
    {
        return new self($field);
    }

    /**
     * @inheritDoc
     */
    public function statusCode(): int
    {
        return self::STATUS_CODE;
    }

    /**
     * @inheritDoc
     */
    public function details(): string
    {
        return sprintf(self::DETAILS, $this->field);
    }

    /**
     * @inheritDoc
     */
    public function source(): ?string
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function parameter(): string
    {
        return self::PARAMETER;
    }

    /**
     * @inheritDoc
     */
    public function code(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function meta(): array
    {
        return ['field' => $this->field];
    }
}
