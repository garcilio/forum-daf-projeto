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
use App\Domain\Identity\User\Banishment;
use App\StructuredApiException;
use RuntimeException;
use Throwable;

/**
 * InvalidBanReason
 *
 * @package App\Domain\Identity\Exception
 */
final class InvalidBanReason extends RuntimeException implements AppDomainException, StructuredApiException
{
    private const string MESSAGE = 'Invalid ban reason';
    private const int STATUS_CODE = 400;

    /**
     * @param string $details Human-readable details about the error.
     * @param string $errorCode Stable, machine-readable error code.
     * @param array<string, string|int|bool> $meta Machine-readable data about the error.
     * @param string|null $source The source of the error (optional).
     * @param Throwable|null $previous The previous throwable used for exception chaining (optional).
     */
    private function __construct(
        private readonly string  $details,
        private readonly string  $errorCode,
        private readonly array   $meta     = [],
        private readonly ?string $source   = null,
        ?Throwable               $previous = null,
    ) {
        parent::__construct(self::MESSAGE, 0, $previous);
    }

    public static function blank(?string $source = null): self
    {
        return new self(
            'The reason for the ban cannot be blank.',
            'invalid_ban_reason_blank',
            source: $source,
        );
    }

    public static function tooShort(?string $source = null): self
    {
        return new self(
            sprintf('The reason for the ban must be at least %d characters long.', Banishment::REASON_MIN_LENGTH),
            'invalid_ban_reason_too_short',
            ['min' => Banishment::REASON_MIN_LENGTH],
            $source,
        );
    }

    public static function tooLong(?string $source = null): self
    {
        return new self(
            sprintf('The reason for the ban must be at most %d characters long.', Banishment::REASON_MAX_LENGTH),
            'invalid_ban_reason_too_long',
            ['max' => Banishment::REASON_MAX_LENGTH],
            $source,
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
        return $this->errorCode;
    }

    /**
     * @inheritDoc
     */
    public function meta(): array
    {
        return $this->meta;
    }
}
