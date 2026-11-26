<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\QuestionView;
use App\Application\Shared\Page;
use ArrayIterator;
use IteratorAggregate;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceCollection;
use Traversable;

/**
 * QuestionViewCollection
 *
 * @package App\Infrastructure\Http\Api\Forum\Question
 */
#[AsResourceCollection(type: 'questions')]
final readonly class QuestionViewCollection implements IteratorAggregate
{
    /**
     * Creates a QuestionViewCollection
     *
     * @param Page<QuestionView> $page
     */
    public function __construct(private Page $page)
    {
    }

    /**
     * @inheritDoc
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->page->items());
    }
}
