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
 * UserSortField
 *
 * What the list of users can be sorted by. The value is the name the API gives the field, as in
 * `sort=-name`. Names and email addresses are sorted whatever their case.
 *
 * @package App\Application\Identity\ListUsers
 */
enum UserSortField: string
{
    case Name = 'name';
    case Email = 'email';

    /**
     * Tells whether sorting by the field shows what order the email addresses are in, which
     * only a caller that may see them can know.
     *
     * @return bool Whether the caller needs to see the email addresses.
     */
    public function needsEmail(): bool
    {
        return $this === self::Email;
    }
}
