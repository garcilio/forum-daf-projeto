<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\PasswordHasher;
use App\Domain\Identity\User\PlainPassword;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * SymfonyPasswordHasher
 *
 * @package App\Infrastructure\Security
 */
#[AsAlias(PasswordHasher::class)]
final readonly class SymfonyPasswordHasher implements PasswordHasher
{
    public function __construct(
        #[Target('user_password')] private PasswordHasherInterface $hasher,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function hash(PlainPassword $plain): HashedPassword
    {
        return HashedPassword::fromHash($this->hasher->hash($plain->reveal()));
    }

    /**
     * @inheritDoc
     */
    public function verify(HashedPassword $hashed, PlainPassword $plain): bool
    {
        return $this->hasher->verify($hashed->value(), $plain->reveal());
    }

    /**
     * @inheritDoc
     */
    public function needsRehash(HashedPassword $hashed): bool
    {
        return $this->hasher->needsRehash($hashed->value());
    }
}
