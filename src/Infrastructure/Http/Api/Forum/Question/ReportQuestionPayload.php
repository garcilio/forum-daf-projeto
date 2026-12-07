<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceObject;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceAttribute;

#[AsResourceObject(type: 'question-reports', generateIdentifier: false)]
final readonly class ReportQuestionPayload
{
    public function __construct(
        #[ResourceAttribute(required: true)]
        public string $reason,
    ) {
    }
}