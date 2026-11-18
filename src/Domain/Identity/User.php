<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Event\UserBanned;
use App\Domain\Identity\Event\UserDemoted;
use App\Domain\Identity\Event\UserDetailsUpdated;
use App\Domain\Identity\Event\UserPasswordChanged;
use App\Domain\Identity\Event\UserPromoted;
use App\Domain\Identity\Event\UserRegistered;
use App\Domain\Identity\Exception\BannedUserCannotBePromoted;
use App\Domain\Identity\Exception\InvalidBanReason;
use App\Domain\Identity\Exception\InvalidUserName;
use App\Domain\Identity\User\Banishment;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Shared\Event\EventGenerator;
use App\Domain\Shared\Event\EventGeneratorMethods;
use Doctrine\ORM\Mapping as ORM;

/**
 * User
 *
 * @package App\Domain\Identity
 */
#[ORM\Entity]
#[ORM\Table(name: 'users')]
class User implements EventGenerator
{
    use EventGeneratorMethods;

    /** Matches the length of the "name" column. */
    public const int NAME_MAX_LENGTH = 255;

    #[ORM\Column(name: 'admin', type: 'boolean', options: ['default' => false])]
    private bool $admin = false;

    #[ORM\Embedded(class: Banishment::class, columnPrefix: false)]
    private ?Banishment $banishment = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $banned = false;

    /**
     * Creates a user instance.
     *
     * @param UserId $userId The user identifier.
     * @param string $name The user's display name.
     * @param Email $email The user's email address.
     * @param HashedPassword $password The user's hashed password.
     */
    private function __construct(
        #[ORM\Id]
        #[ORM\GeneratedValue(strategy: 'NONE')]
        #[ORM\Column(name: 'id', type: 'user_id')]
        private readonly UserId $userId,

        #[ORM\Column(name: 'name', type: 'string')]
        private string $name,

        #[ORM\Column(name: 'email', type: 'email', unique: true)]
        private Email $email,

        #[ORM\Column(name: 'password', type: 'hashed_password')]
        private HashedPassword $password,
    ) {
    }

    /**
     * Registers a new user with the given name, email address, and password.
     *
     * A new user identifier is generated and a registration domain event is recorded.
     *
     * @param string $name The user's display name.
     * @param Email $email The user's email address.
     * @param HashedPassword $password The user's already hashed password.
     *
     * @return User The newly registered user.
     *
     * @throws InvalidUserName If the name is blank or longer than {@see NAME_MAX_LENGTH} characters.
     */
    public static function register(string $name, Email $email, HashedPassword $password): User
    {
        self::assertValidName($name);

        $user = new self(UserId::generate(), $name, $email, $password);
        $user->recordThat(new UserRegistered($user->userId, $name, $email));

        return $user;
    }

    /**
     * Updates the user's name and email address.
     *
     * @param string $name The new display name.
     * @param Email $email The new email address.
     *
     * @return User The updated user.
     *
     * @throws InvalidUserName If the name is blank or longer than {@see NAME_MAX_LENGTH} characters.
     */
    public function updateDetails(string $name, Email $email): User
    {
        self::assertValidName($name);

        $this->name = $name;
        $this->email = $email;
        $this->recordThat(new UserDetailsUpdated($this->userId, $name, $email));
        return $this;
    }

    /**
     * Replaces the user's password.
     *
     * @param HashedPassword $password The new, already hashed, password.
     *
     * @return User The user with the new password.
     */
    public function changePassword(HashedPassword $password): User
    {
        $this->password = $password;
        $this->recordThat(new UserPasswordChanged($this->userId));
        return $this;
    }

    /**
     * Promotes the user to an admin.
     *
     * Nothing happens, and no event is recorded, when the user already is an admin.
     *
     * @return User The promoted user.
     * @throws BannedUserCannotBePromoted If the user is banned and is not an admin.
     */
    public function promote(): User
    {
        if ($this->isAdmin()) {
            return $this;
        }

        if ($this->isBanned()) {
            throw BannedUserCannotBePromoted::withIdentifier($this->userId->value());
        }

        $this->admin = true;
        $this->recordThat(new UserPromoted($this->userId));
        return $this;
    }

    /**
     * Demotes the user from an admin.
     *
     * Nothing happens, and no event is recorded, when the user is not an admin.
     *
     * @return User The demoted user.
     */
    public function demote(): User
    {
        if (!$this->isAdmin()) {
            return $this;
        }

        $this->admin = false;
        $this->recordThat(new UserDemoted($this->userId));
        return $this;
    }

    /**
     * Bans the user.
     *
     * Nothing happens, and no event is recorded, when the user already is banned: the first
     * banishment, with its reason and its date, is the one that stays.
     *
     * @param string $reason The reason for the ban.
     *
     * @return User The banned user.
     * @throws InvalidBanReason If the reason is blank, too short or too long, see {@see Banishment}.
     */
    public function ban(string $reason): User
    {
        if ($this->isBanned()) {
            return $this;
        }

        $event = new UserBanned($this->userId, $reason);
        $this->banishment = Banishment::withReason($reason, $event->occurredOn());
        $this->banned = true;
        $this->recordThat($event);
        return $this;
    }

    /**
     * Returns the user's unique identifier.
     *
     * @return UserId The user identifier.
     */
    public function userId(): UserId
    {
        return $this->userId;
    }

    /**
     * Returns the user's display name.
     *
     * @return string The user's display name.
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns the user's email address.
     *
     * @return Email The user's email address.
     */
    public function email(): Email
    {
        return $this->email;
    }

    /**
     * Returns the user's password.
     *
     * @return HashedPassword The user's password.
     */
    public function password(): HashedPassword
    {
        return $this->password;
    }

    /**
     * Returns whether the user is an admin.
     *
     * @return bool Whether the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->admin;
    }

    /**
     * Returns whether the user is banned.
     *
     * @return bool Whether the user is banned.
     */
    public function isBanned(): bool
    {
        return $this->banned;
    }

    /**
     * Returns the banishment of the user.
     *
     * The banned flag decides: when the banishment columns are all NULL the ORM does not hydrate a null,
     * it hydrates a Banishment with its properties uninitialized, and that one must never be returned.
     *
     * @return Banishment|null The banishment, or null when the user is not banned.
     */
    public function banishment(): ?Banishment
    {
        return $this->banned ? $this->banishment : null;
    }

    /**
     * Makes sure the given name can be used as a display name.
     *
     * @param string $name The name to check.
     *
     * @throws InvalidUserName If the name is blank or longer than {@see NAME_MAX_LENGTH} characters.
     */
    private static function assertValidName(string $name): void
    {
        if (trim($name) === '') {
            throw InvalidUserName::blank();
        }

        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw InvalidUserName::tooLong();
        }
    }
}
