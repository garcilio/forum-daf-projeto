<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\User;

use App\Domain\AppDomainException;
use App\Domain\Identity\Exception\InvalidEmailAddress;
use App\Domain\Shared\Equatable;
use JsonSerializable;
use Stringable;

/**
 * Email
 *
 * The address is validated with PHP's FILTER_VALIDATE_EMAIL, which means ASCII-only
 * addresses (internationalized local parts and domains are rejected on purpose), and is
 * normalized to lower case on creation, so equality is case-insensitive.
 *
 * @package App\Domain\Identity\User
 */
final readonly class Email implements JsonSerializable, Stringable, Equatable
{
    /** Maximum length of an address (RFC 5321, section 4.5.3.1.3). */
    public const int MAX_LENGTH = 254;

    /**
     * Creates an email address instance.
     *
     * @param string $emailAddress The normalized email address value.
     */
    private function __construct(private string $emailAddress)
    {
    }

    /**
     * Creates an email address instance from a string.
     *
     * @param string $emailAddress The email address value.
     *
     * @return Email The email address instance, with the address in lower case.
     *
     * @throws AppDomainException|InvalidEmailAddress If the email address is invalid.
     */
    public static function fromString(string $emailAddress): self
    {
        if (strlen($emailAddress) > self::MAX_LENGTH
            || filter_var($emailAddress, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw InvalidEmailAddress::forAddress($emailAddress);
        }

        return new self(strtolower($emailAddress));
    }

    /**
     * Returns the email address value.
     *
     * @return string The email address value.
     */
    public function value(): string
    {
        return $this->emailAddress;
    }

    /**
     * @inheritDoc
     */
    public function __toString(): string
    {
        return $this->emailAddress;
    }

    /**
     * @inheritDoc
     */
    public function jsonSerialize(): string
    {
        return (string) $this;
    }

    /**
     * @inheritDoc
     */
    public function equalsTo(object $other): bool
    {
        return $other::class === static::class && $this->emailAddress === $other->emailAddress;
    }
}
