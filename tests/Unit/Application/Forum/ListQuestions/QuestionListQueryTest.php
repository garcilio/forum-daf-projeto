<?php
/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Unit\Application\Forum\ListQuestions;

use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Shared\PageRequest;

it('has a page request', function () {
    $pageRequest = new PageRequest(1);
    $query = new QuestionListQuery($pageRequest);
    expect($query->pageRequest)->toBe($pageRequest);
});
