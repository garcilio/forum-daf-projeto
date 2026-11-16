<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Admin;

use App\Application\Identity\ListUsers\UserFilter;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * UserListParameters
 *
 * The `filter` (all, admins or banned) and `q` (text to search by) query parameters of the
 * users page of the administration.
 *
 * @package App\Infrastructure\Http\Admin
 */
final readonly class UserListParameters
{
    public const string ALL = 'all';
    public const string ADMINS = 'admins';
    public const string BANNED = 'banned';

    /** The longest text the list is searched by. */
    public const int TEXT_MAX_LENGTH = 100;

    /**
     * @param string $filter Which users to show: all, admins or banned.
     * @param string|null $q Text a user's name or email address must contain.
     */
    public function __construct(
        #[Assert\Choice(choices: [self::ALL, self::ADMINS, self::BANNED])]
        public string $filter = self::ALL,
        #[Assert\Length(max: self::TEXT_MAX_LENGTH)]
        public ?string $q = null,
    ) {
    }

    /**
     * Returns the filter the parameters ask for.
     *
     * @return UserFilter The filter.
     */
    public function toFilter(): UserFilter
    {
        return new UserFilter(
            $this->q,
            admin: $this->filter === self::ADMINS ? true : null,
            banned: $this->filter === self::BANNED ? true : null,
        );
    }
}
