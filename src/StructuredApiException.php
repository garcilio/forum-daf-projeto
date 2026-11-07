<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App;

use App\ApiAwareException;

/**
 * StructuredApiException
 *
 *  Optional extension of ApiAwareException for errors that carry machine-readable data.
 *  It is rendered as the JSON:API error `code` and `meta` members; `details()` stays a
 *  plain string, so exceptions that do not need this are unaffected. Never put display text
 *  in either member: the API is language-agnostic.
 *
 * @package App
 */
interface StructuredApiException extends ApiAwareException
{
    /**
     * Stable, machine-readable error code.
     */
    public function code(): string;

    /**
     * Machine-readable data about the error (ISO-8601 dates, identifiers, enums).
     *
     * @return array<string, string|int|bool>
     */
    public function meta(): array;
}
