<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum\Question;

enum VoteIntention: string
{
    case Up = 'up';
    case Down = 'down';

    public function change(): int
    {
        return match ($this) {
            self::Up => 1,
            self::Down => -1,
        };
    }
}