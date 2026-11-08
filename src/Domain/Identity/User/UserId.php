<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Identity\User;

use App\Domain\Shared\AggregateIdentifier;
use App\Domain\Shared\AggregateIdentifierMethods;

/**
 * UserId
 *
 * @package App\Domain\Identity\User
 */
final readonly class UserId implements AggregateIdentifier
{
    use AggregateIdentifierMethods;
}
