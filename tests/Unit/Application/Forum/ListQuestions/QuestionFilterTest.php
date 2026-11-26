<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Application\Forum\ListQuestions;

use App\Application\Forum\ListQuestions\QuestionFilter;
use App\Domain\Identity\User\UserId;

it('narrows nothing by default', function () {
    $filter = new QuestionFilter();

    expect($filter->text)->toBeNull()
        ->and($filter->owner)->toBeNull();
});

it('holds the text and the owner', function () {
    $owner = UserId::generate();
    $filter = new QuestionFilter('symfony', $owner);

    expect($filter->text)->toBe('symfony')
        ->and($filter->owner)->toBe($owner);
});

it('trims the text', function () {
    expect(new QuestionFilter('  symfony  ')->text)->toBe('symfony');
});

it('takes blank text as no criterion', function (string $text) {
    expect(new QuestionFilter($text)->text)->toBeNull();
})->with([
    'empty' => '',
    'spaces' => '   ',
    'new line' => "\n",
]);
