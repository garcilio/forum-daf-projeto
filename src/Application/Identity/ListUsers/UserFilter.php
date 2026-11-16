<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Identity\ListUsers;

/**
 * UserFilter
 *
 * What narrows down the list of users. A criterion that is null does not narrow anything.
 *
 * @package App\Application\Identity\ListUsers
 */
final readonly class UserFilter
{
    /** @var string|null The text the users must contain, or null. Never blank. */
    public ?string $text;

    /**
     * @param string|null $text Text a user's name (and email address, when the caller may see
     *                          it) must contain, whatever its case. Blank text is no criterion.
     * @param bool|null $admin Only the users that are (true) or are not (false) admins.
     * @param bool|null $banned Only the users that are (true) or are not (false) banned.
     */
    public function __construct(
        ?string $text = null,
        public ?bool $admin = null,
        public ?bool $banned = null,
    ) {
        $text = $text === null ? null : trim($text);
        $this->text = $text === '' ? null : $text;
    }
}
