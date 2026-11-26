<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Application\Forum\ListQuestions;

use App\Application\Forum\ListQuestions\QuestionList;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Forum\QuestionReader;
use App\Application\Shared\Page;
use App\Application\Shared\PageRequest;
use App\Application\Shared\Pagination;

it('users question reader to return a paginated collection of matching questions', function () {
    $queryReader = \Mockery::mock(QuestionReader::class);
    $page = new Page([], new Pagination(1, 20, 0));
    $questionListQuery = new QuestionListQuery(new PageRequest(1));

    $queryReader->shouldReceive('search')
        ->with($questionListQuery)
        ->andReturn($page);

    $questionList = new QuestionList($queryReader);

    expect($questionList($questionListQuery))->toBe($page);
});
