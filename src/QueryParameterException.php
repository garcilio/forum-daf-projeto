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
 * QueryParameterException
 *
 * An ApiAwareException whose source is a query parameter, not a place in the request body: it
 * is rendered as the JSON:API error `source.parameter`, where `source()` is the `pointer`.
 *
 * @package App
 */
interface QueryParameterException extends ApiAwareException
{
    /**
     * Retrieves the query parameter that is to blame.
     *
     * @return string The name of the parameter, as in `sort` or `page[size]`.
     */
    public function parameter(): string;
}
