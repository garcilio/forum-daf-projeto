<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App;

/**
 * ApiAwareException
 *
 * @package App
 */
interface ApiAwareException extends AppException
{
    /**
     * Retrieves the status code.
     *
     * @return int The HTTP status code.
     */
    public function statusCode(): int;

    /**
     * Retrieves the details as a string.
     *
     * @return string The details in string format.
     */
    public function details(): string;

    /**
     * Retrieves the source of the exception.
     *
     * @return string|null The source of the exception, or null if not available.
     */
    public function source(): ?string;
}
