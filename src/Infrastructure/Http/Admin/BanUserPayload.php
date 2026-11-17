<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Admin;

/**
 * BanUserPayload
 *
 * What the form that bans a user sends. The reason is not validated here: the domain decides
 * what a valid reason is, and the page shows what it says when the reason is not one.
 *
 * @package App\Infrastructure\Http\Admin
 */
final readonly class BanUserPayload
{
    /**
     * @param string $reason Why the user is banned. A missing reason is a blank one.
     */
    public function __construct(public string $reason = '')
    {
    }
}
