<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\User;

use App\Domain\Identity\Exception\InvalidPassword;

/**
 * HashedPassword
 *
 * Deliberately neither Stringable nor JsonSerializable: a hash must not reach
 * API responses or logs through a cast or a json_encode().
 *
 * @package App\Domain\Identity\User
 */
final readonly class HashedPassword
{
    /**
     * Initializes the instance with the provided hash.
     *
     * @param string $hash The hashed password value.
     */
    private function __construct(private string $hash)
    {
    }

    /**
     * Creates an instance from the given hash value.
     *
     * @param string $hash Hash value used to initialize the instance.
     *
     * @return self New instance initialized with the provided hash.
     * @throws InvalidPassword If the hash is empty.
     */
    public static function fromHash(string $hash): self
    {
        if ($hash === '') {
            throw InvalidPassword::emptyHash();
        }

        return new self($hash);
    }

    /**
     * Returns the stored hash value.
     *
     * @return string Stored hash value.
     */
    public function value(): string
    {
        return $this->hash;
    }
}
