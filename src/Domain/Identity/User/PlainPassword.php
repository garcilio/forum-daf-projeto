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
use App\Domain\Identity\Exception\InvalidPassword;
use LogicException;
use SensitiveParameter;

/**
 * PlainPassword
 *
 * @package App\Domain\Identity\User
 */
final readonly class PlainPassword
{
    public const int MIN = 8; // characters
    public const int MAX = 4096; // bytes; Symfony rejects values higher than this (CVE-2013-5750)

    /**
     * Initializes the instance with its string value.
     *
     * @param string $value The string value of the plain password.
     */
    private function __construct(#[SensitiveParameter] private string $value)
    {
    }

    /**
     * Creates a plain password instance from the given string.
     *
     * @param string $string The string value of the plain password.
     * @return PlainPassword The created plain password instance.
     * @throws AppDomainException|InvalidPassword If the password is invalid.
     */
    public static function fromString(#[SensitiveParameter] string $string): PlainPassword
    {
        self::validate($string);
        return new self($string);
    }

    /**
     * Reveals the string value of the plain password.
     *
     * @return string The string value of the plain password.
     */
    public function reveal(): string
    {
        return $this->value;
    }

    /**
     * Secures the display of the value when debugging.
     *
     * @return array<string, string> The debug information.
     */
    public function __debugInfo(): array
    {
        return ['value' => '********'];
    }

    /**
     * Prevents serialization of the plain password.
     *
     * @throws LogicException Always thrown because plain passwords cannot be serialized.
     */
    public function __serialize(): array
    {
        throw new LogicException('PlainPassword cannot be serialized');
    }

    /**
     * Validates the given string value of the plain password.
     *
     * @param string $value The string value of the plain password.
     * @throws AppDomainException|InvalidPassword If the password is too short.
     */
    private static function validate(#[SensitiveParameter] string $value): void
    {
        if (mb_strlen($value) < self::MIN) {
            throw InvalidPassword::passwordTooShort();
        }

        if (strlen($value) > self::MAX) {
            throw InvalidPassword::passwordTooLong();
        }
    }
}
