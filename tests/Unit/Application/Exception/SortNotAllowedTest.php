<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Exception;

use App\Application\Exception\SortNotAllowed;
use App\ApiAwareException;
use App\AppException;
use App\QueryParameterException;
use App\StructuredApiException;
use RuntimeException;

arch('it is an exception of the application that the API knows how to answer')
    ->expect(SortNotAllowed::class)
    ->toBeFinal()
    ->toImplement(AppException::class)
    ->toImplement(ApiAwareException::class)
    ->toImplement(StructuredApiException::class)
    ->toImplement(QueryParameterException::class);

it('is a bad request about the sort parameter', function () {
    $error = SortNotAllowed::by('email');

    expect($error)->toBeInstanceOf(RuntimeException::class)
        ->and($error->statusCode())->toBe(400)
        ->and($error->parameter())->toBe('sort')
        ->and($error->source())->toBeNull();
});

it('says which field the caller cannot sort by', function () {
    $error = SortNotAllowed::by('email');

    expect($error->details())->toBe('The list cannot be sorted by "email" for this caller.')
        ->and($error->code())->toBe('sort_not_allowed')
        ->and($error->meta())->toBe(['field' => 'email']);
});