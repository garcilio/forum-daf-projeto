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
use App\Domain\Identity\User\PlainPassword;
use App\StructuredApiException;
use RuntimeException;
use Throwable;

/**
 * InvalidPassword
 *
 * @package App\Domain\Identity\Exception
 */
final class InvalidPassword extends RuntimeException implements AppDomainException, StructuredApiException
{
    /**
     * @param string $message The exception message.
     * @param string $errorCode Stable, machine-readable error code.
     * @param string $details Human-readable details about the error.
     * @param array<string, string|int|bool> $meta Machine-readable data about the error.
     * @param int $statusCode The HTTP status code (default: 400).
     * @param string|null $source The source of the error (optional).
     * @param Throwable|null $previous The previous throwable used for exception chaining (optional).
     */
    public function __construct(
        string                   $message,
        private readonly string  $errorCode  = 'invalid_password',
        private readonly string  $details    = 'The password is not valid. Use a different password and try again.',
        private readonly array   $meta       = [],
        private readonly int     $statusCode = 400,
        private readonly ?string $source     = null,
        ?Throwable               $previous   = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function passwordTooShort(?string $source = null): self
    {
        return new self(
            'Password is too short',
            'invalid_password_too_short',
            sprintf('The password is too short. Password must be at least %d characters long.', PlainPassword::MIN),
            ['min' => PlainPassword::MIN],
            source: $source,
        );
    }

    public static function passwordTooLong(?string $source = null): self
    {
        return new self(
            'Password is too long',
            'invalid_password_too_long',
            sprintf('The password is too long. Password must be at most %d bytes long.', PlainPassword::MAX),
            ['max' => PlainPassword::MAX],
            source: $source,
        );
    }

    public static function incorrect(?string $source = null): self
    {
        return new self(
            'Password is incorrect',
            'incorrect_password',
            'The current password is not correct.',
            source: $source,
        );
    }

    public static function emptyHash(): self
    {
        return new self(
            'Password hash is empty',
            'invalid_password_hash',
            'The stored password hash is empty.',
            statusCode: 500,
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
