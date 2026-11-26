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
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Shared\PageRequest;

it('has a page request', function () {
    $pageRequest = new PageRequest(1);
    $query = new QuestionListQuery($pageRequest);
    expect($query->pageRequest)->toBe($pageRequest);
});

it('has a filter', function () {
    $filter = new QuestionFilter('symfony');
    $query = new QuestionListQuery(new PageRequest(), $filter);

    expect($query->filter)->toBe($filter);
});

it('asks for the first page, with no filter, by default', function () {
    $query = new QuestionListQuery();

    expect($query->pageRequest->number)->toBe(1)
        ->and($query->filter->text)->toBeNull()
        ->and($query->filter->owner)->toBeNull();
});
