<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\Api\Forum\Question;

use App\Domain\Identity\User\UserId;
use App\Infrastructure\Http\Api\Forum\Question\QuestionFilterParameters;

it('turns into a filter', function () {
    $owner = UserId::generate();
    $filter = new QuestionFilterParameters(' symfony ', $owner->value())->toFilter();

    expect($filter->text)->toBe('symfony')
        ->and($filter->owner->equalsTo($owner))->toBeTrue();
});

it('turns into an empty filter when nothing was asked for', function () {
    $filter = new QuestionFilterParameters()->toFilter();

    expect($filter->text)->toBeNull()
        ->and($filter->owner)->toBeNull();
});

it('takes a blank owner as no criterion', function () {
    expect(new QuestionFilterParameters(owner: '')->toFilter()->owner)->toBeNull();
});

it('keeps only the criteria that were asked for in the query', function () {
    $owner = UserId::generate();

    expect(new QuestionFilterParameters('symfony', $owner->value())->toQuery())
        ->toBe(['text' => 'symfony', 'owner' => $owner->value()])
        ->and(new QuestionFilterParameters('  ')->toQuery())->toBe([])
        ->and(new QuestionFilterParameters()->toQuery())->toBe([]);
});
