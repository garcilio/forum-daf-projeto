<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Users;

use App\Application\Identity\ListUsers\UserFilter;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * UserFilterParameters
 *
 * The `filter[text]`, `filter[admin]` and `filter[banned]` query parameters of the list of
 * users. The flags are `true` or `false` (or `1` and `0`).
 *
 * @package App\Infrastructure\Http\Api\Users
 */
final readonly class UserFilterParameters
{
    /** The longest text a list of users is searched by. */
    public const int TEXT_MAX_LENGTH = 100;

    /**
     * @param string|null $text Text a user's name (and email address) must contain.
     * @param bool|null $admin Only the admins (true) or the users that are not admins (false).
     * @param bool|null $banned Only the banned users (true) or the users that are not banned (false).
     */
    public function __construct(
        #[Assert\Length(max: self::TEXT_MAX_LENGTH)]
        public ?string $text = null,
        public ?bool $admin = null,
        public ?bool $banned = null,
    ) {
    }

    /**
     * Returns the filter the parameters ask for.
     *
     * @return UserFilter The filter.
     */
    public function toFilter(): UserFilter
    {
        return new UserFilter($this->text, $this->admin, $this->banned);
    }

    /**
     * Returns the `filter` query parameters that were asked for, to keep them in the links of
     * the other pages. A criterion that was not asked for is left out.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $filter = $this->toFilter();

        return array_filter([
            'text' => $filter->text,
            'admin' => self::flag($filter->admin),
            'banned' => self::flag($filter->banned),
        ], static fn (?string $value): bool => $value !== null);
    }

    private static function flag(?bool $value): ?string
    {
        return $value === null ? null : ($value ? 'true' : 'false');
    }
}
