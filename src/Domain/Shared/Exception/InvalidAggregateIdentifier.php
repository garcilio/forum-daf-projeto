<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Shared\Exception;

use App\Domain\AppDomainException;
use App\StructuredApiException;
use RuntimeException;
use Throwable;

/**
 * InvalidAggregateIdentifier
 *
 * @package App\Domain\Shared\Exception
 */
final class InvalidAggregateIdentifier extends RuntimeException implements AppDomainException, StructuredApiException
{

    private const string MESSAGE = 'The provided %s identifier "%s" is invalid.';
    private const string DETAILS = 'The %s identifier is an UUID sequence of characters. Check the format and try again.';

    /**
     * Creates a message for an invalid aggregate identifier on a runtime exception.
     *
     * @param string $aggregateName The name of the aggregate.
     * @param string $identifier The identifier associated with the aggregate.
     * @param int $statusCode The status code for the exception (default: 400).
     * @param string|null $source The source of the error (optional).
     * @param Throwable|null $previous The previous throwable used for exception chaining (optional).
     *
     * @return void
     */
    public function __construct(
        private readonly string  $aggregateName,
        private readonly string  $identifier,
        private readonly int     $statusCode = 400,
        private readonly ?string $source     = null,
        ?Throwable               $previous   = null,
    ) {
        parent::__construct(sprintf(self::MESSAGE, $aggregateName, $identifier), 1, $previous);
    }

    /**
     * @inheritDoc
     */
    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @inheritDoc
     */
    public function details(): string
    {
        return sprintf(self::DETAILS, $this->aggregateName);
    }

    /**
     * @inheritDoc
     */
    public function source(): ?string
    {
        return $this->source;
    }

    /**
     * @inheritDoc
     */
    public function code(): string
    {
        return 'invalid_aggregate_identifier';
    }

    /**
     * @inheritDoc
     */
    public function meta(): array
    {
        return [
            'aggregate' => $this->aggregateName,
            'identifier' => $this->identifier,
        ];
    }
}
