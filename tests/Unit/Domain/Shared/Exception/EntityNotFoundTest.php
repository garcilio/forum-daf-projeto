<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Shared\Exception;

use App\Domain\Shared\Exception\EntityNotFound;
use RuntimeException;

it('has the aggregate name and identifier that were not found', function () {
    $exception = new EntityNotFound('user', '01a1b891-8091-720f-932d-224cd53a3f69');

    expect($exception->getMessage())->toBe('user is not found.')
        ->and($exception->details())->toBe('The user with identifier "01a1b891-8091-720f-932d-224cd53a3f69" is not found.')
        ->and($exception->statusCode())->toBe(404)
        ->and($exception->getCode())->toBe(404)
        ->and($exception->source())->toBeNull()
        ->and($exception->getPrevious())->toBeNull()
        ->and($exception->code())->toBe('entity_not_found')
        ->and($exception->meta())->toBe([
            'aggregate' => 'user',
            'identifier' => '01a1b891-8091-720f-932d-224cd53a3f69',
        ]);
});

it('keeps the status code, the source and the previous exception', function () {
    $previous = new RuntimeException('cause');

    $exception = new EntityNotFound('user', 'abc', 410, '/data/id', $previous);

    expect($exception->statusCode())->toBe(410)
        ->and($exception->source())->toBe('/data/id')
        ->and($exception->getPrevious())->toBe($previous);
});
