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
 * EntityNotFound
 *
 * @package App\Domain\Shared\Exception
 */
final class EntityNotFound extends RuntimeException implements AppDomainException, StructuredApiException
{

    private const string MESSAGE = '%s is not found.';
    private const string DETAILS = 'The %s with identifier "%s" is not found.';

    public function __construct(
        private readonly string  $aggregateName,
        private readonly string  $identifier,
        private readonly int     $statusCode = 404,
        private readonly ?string $source     = null,
        ?Throwable               $previous   = null,
    ) {
        parent::__construct(
            sprintf(self::MESSAGE, $aggregateName),
            $statusCode,
            $previous,
        );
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
        return sprintf(self::DETAILS, $this->aggregateName, $this->identifier);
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
        return 'entity_not_found';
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
