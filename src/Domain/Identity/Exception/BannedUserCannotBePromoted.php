<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\Exception;

use App\Domain\AppDomainException;
use App\StructuredApiException;
use RuntimeException;
use Throwable;

/**
 * BannedUserCannotBePromoted
 *
 * @package App\Domain\Identity\Exception
 */
final class BannedUserCannotBePromoted extends RuntimeException implements AppDomainException, StructuredApiException
{
    private const string MESSAGE = 'Banned user cannot be promoted';
    private const string DETAILS = 'The user "%s" is banned and cannot be promoted.';
    private const string CODE = 'banned_user_cannot_be_promoted';
    private const int STATUS_CODE = 409;

    /**
     * @param string $details Human-readable details about the error.
     * @param array<string, string|int|bool> $meta Machine-readable data about the error.
     * @param string|null $source The source of the error (optional).
     * @param Throwable|null $previous The previous throwable used for exception chaining (optional).
     */
    private function __construct(
        private readonly string  $details,
        private readonly array   $meta     = [],
        private readonly ?string $source   = null,
        ?Throwable               $previous = null,
    ) {
        parent::__construct(self::MESSAGE, 0, $previous);
    }

    public static function withIdentifier(string $userId, ?string $source = null, ?Throwable $previous = null): self
    {
        return new self(
            details: sprintf(self::DETAILS, $userId),
            meta: ['userId' => $userId],
            source: $source,
            previous: $previous,
        );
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
        return $this->details;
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
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function meta(): array
    {
        return $this->meta;
    }
}
