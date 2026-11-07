<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\User;

/**
 * PasswordHasher
 *
 * @package App\Domain\Identity\User
 */
interface PasswordHasher
{
    /**
     * Hashes a plain password value.
     *
     * @param PlainPassword $plain The plain password to hash.
     *
     * @return HashedPassword The resulting hashed password.
     */
    public function hash(PlainPassword $plain): HashedPassword;

    /**
     * Verifies whether the plain password matches the hashed password.
     *
     * @param HashedPassword $hashed The hashed password to compare against.
     * @param PlainPassword $plain The plain password to verify.
     *
     * @return bool True when the plain password matches the hash, false otherwise.
     */
    public function verify(HashedPassword $hashed, PlainPassword $plain): bool;

    /**
     * Determines whether the given hashed password should be rehashed.
     *
     * @param HashedPassword $hashed The hashed password to evaluate.
     *
     * @return bool True if the hash should be regenerated; false otherwise.
     */
    public function needsRehash(HashedPassword $hashed): bool;
}
