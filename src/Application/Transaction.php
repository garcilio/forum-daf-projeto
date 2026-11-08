<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application;

use App\Application\Exception\UniqueConstraintViolation;

/**
 * Transaction
 *
 * Runs an operation atomically: the changes it makes are persisted together when it
 * returns, or discarded when it fails.
 *
 * @package App\Application
 */
interface Transaction
{
    /**
     * Runs the operation inside a transaction and persists its changes.
     *
     * @template T
     *
     * @param callable(): T $operation The operation to run.
     *
     * @return T The value returned by the operation.
     *
     * @throws UniqueConstraintViolation If persisting the changes would duplicate a unique value.
     */
    public function run(callable $operation): mixed;
}
