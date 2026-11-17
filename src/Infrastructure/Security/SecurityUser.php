<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Identity\User;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * SecurityUser
 *
 * What the security system knows about a signed in user. The domain's User does not
 * implement the framework's interfaces, so this adapter carries just what authentication
 * needs: the identifier (the email address), the display name, the password hash, the
 * roles and whether the user is banned.
 *
 * @package App\Infrastructure\Security
 */
final readonly class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * @param string $userId The identifier of the user in the domain.
     * @param string $name The user's display name.
     * @param string $email The email address, which is also the security identifier.
     * @param string $password The password hash.
     * @param list<string> $roles The roles of the user.
     * @param bool $banned Whether the user is banned, and so not allowed to sign in.
     */
    public function __construct(
        private string $userId,
        private string $name,
        private string $email,
        private string $password,
        private array $roles = ['ROLE_USER'],
        private bool $banned = false,
    ) {
    }

    /**
     * Creates the security user that represents a domain user.
     *
     * An admin of the domain gets the ROLE_ADMIN role. A user that is banned is still loaded, so
     * the sign in can tell why it is refused.
     *
     * @param User $user The domain user.
     *
     * @return self The security user.
     */
    public static function fromUser(User $user): self
    {
        return new self(
            $user->userId()->value(),
            $user->name(),
            $user->email()->value(),
            $user->password()->value(),
            $user->isAdmin() ? ['ROLE_ADMIN'] : ['ROLE_USER'],
            $user->isBanned(),
        );
    }

    /**
     * Returns the identifier of the user in the domain.
     *
     * @return string The user identifier.
     */
    public function userId(): string
    {
        return $this->userId;
    }

    /**
     * Returns the user's display name.
     *
     * @return string The display name.
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Tells whether the user is banned.
     *
     * @return bool Whether the user is banned.
     */
    public function isBanned(): bool
    {
        return $this->banned;
    }

    /**
     * @inheritDoc
     */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @inheritDoc
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * @inheritDoc
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    /**
     * Keeps the password hash out of the session: only a checksum is stored, which is enough
     * for the security system to notice that the password changed.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);

        return $data;
    }
}
