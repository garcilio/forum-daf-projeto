<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Domain\Shared\Exception;

use App\Domain\Shared\Exception\InvalidAggregateIdentifier;

it('has the aggregate name and identifier that was used wrongly', function () {
    $aggregateName = 'Tests\Unit\EntityIdentifier';
    $identifier = '1234';
    $exception = new InvalidAggregateIdentifier($aggregateName, $identifier);
    $details = 'The %s identifier is an UUID sequence of characters. Check the format and try again.';
    $message = 'The provided %s identifier "%s" is invalid.';

    expect($exception)->toBeInstanceOf(InvalidAggregateIdentifier::class)
        ->and($exception->details())->toBe(sprintf($details, $aggregateName))
    ->and($exception->getMessage())->toBe(sprintf($message, $aggregateName, $identifier))
    ->and($exception->source())->toBeNull()
    ->and($exception->statusCode())->toBe(400)
    ->and($exception->code())->toBe('invalid_aggregate_identifier')
    ->and($exception->meta())->toBe([
        'aggregate' => $aggregateName,
        'identifier' => $identifier,
    ]);
});
