<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Exception;

use App\AppException;
use RuntimeException;

/**
 * UniqueConstraintViolation
 *
 * Raised by a {@see \App\Application\Transaction} when the store refuses a change because it
 * would duplicate a value that must be unique. It does not say which value: the use case
 * that ran the transaction knows what it was trying to write and translates this into its
 * own error.
 *
 * @package App\Application\Exception
 */
final class UniqueConstraintViolation extends RuntimeException implements AppException
{
}
