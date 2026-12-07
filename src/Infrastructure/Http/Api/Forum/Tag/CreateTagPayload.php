<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Tag;

use Slick\JSONAPI\Object\SchemaDiscover\Attributes\AsResourceObject;
use Slick\JSONAPI\Object\SchemaDiscover\Attributes\ResourceAttribute;

#[AsResourceObject(type: 'tags', generateIdentifier: false)]
final readonly class CreateTagPayload
{
    public function __construct(
        #[ResourceAttribute(required: true)]
        public string $name
    ) {
    }
}
