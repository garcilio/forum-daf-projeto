<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Forum\Question;

use App\Domain\Shared\AggregateIdentifier;
use App\Domain\Shared\AggregateIdentifierMethods;

/**
 * QuestionId
 *
 * @package App\Domain\Forum\Question
 */
final readonly class QuestionId implements AggregateIdentifier
{
    use AggregateIdentifierMethods;
}
