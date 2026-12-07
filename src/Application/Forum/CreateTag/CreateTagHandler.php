<?php

declare(strict_types=1);

namespace App\Application\Forum\CreateTag;

use App\Domain\Forum\Tag;
use App\Domain\Forum\TagRepository;

final readonly class CreateTagHandler
{
    public function __construct(
        private TagRepository $tags
    ) {
    }

    public function __invoke(CreateTagCommand $command): void
    {
        $this->tags->add(new Tag($command->name));
    }
}
