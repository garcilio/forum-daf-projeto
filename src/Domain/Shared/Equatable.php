<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Equatable
 *
 * @package App\Domain\Shared
 */
interface Equatable
{

    /**
     * Determines whether the given object is equal to this instance.
     *
     * @param object $other The object to compare with this instance.
     *
     * @return bool True when both objects are considered equal; false otherwise.
     */
    public function equalsTo(object $other): bool;

}
