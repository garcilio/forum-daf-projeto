<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\GetThread;

/**
 * GetThreadQuery
 *
 * @package App\Application\Forum\GetThread
 */
final readonly class GetThreadQuery
{
    /**
     * @param string $threadId The thread identifier, as a string.
     */
    public function __construct(public string $threadId)
    {
    }
}
