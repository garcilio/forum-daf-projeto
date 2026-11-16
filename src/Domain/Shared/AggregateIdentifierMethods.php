<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Shared;

use App\Domain\Shared\Exception\InvalidAggregateIdentifier;
use Ramsey\Uuid\Uuid;
use ReflectionClass;

/**
 * AggregateIdentifierMethods
 *
 * @package App\Domain\Shared
 */
trait AggregateIdentifierMethods
{
    /**
     * Wraps an already validated UUID string.
     *
     * Instances are created through {@see generate()} or {@see fromString()}.
     *
     * @param string $value
     */
    public function __construct(private readonly string $value)
    {
        self::validateUuidFormat($value);
    }

    /**
     * Generates a new identifier backed by a time-ordered UUID (v7).
     *
     * @return static
     */
    public static function generate(): static
    {
        return new static(Uuid::uuid7()->toString());
    }

    /**
     * Creates an aggregate identifier from the provided string
     *
     * @param string $toString
     * @return static
     * @throws InvalidAggregateIdentifier When the string is not a valid UUID.
     */
    public static function fromString(string $toString): static
    {
        self::validateUuidFormat($toString);

        return new static($toString);
    }

    /**
     * @param string $toString
     * @return void
     */
    private static function validateUuidFormat(string $toString): void
    {
        if (!Uuid::isValid($toString)) {
            throw new InvalidAggregateIdentifier(
                (new ReflectionClass(static::class))->getShortName(),
                $toString,
            );
        }
    }

    /**
     * @return string
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function equalsTo(object $other): bool
    {
        return $other::class === static::class && $this->value === $other->value;
    }

    /**
     * @inheritDoc
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function jsonSerialize(): string
    {
        return (string) $this;
    }
}
