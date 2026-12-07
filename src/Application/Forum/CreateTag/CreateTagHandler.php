<?php

declare(strict_types=1);

namespace App\Application\Forum\CreateTag;

use App\Application\Transaction;
use App\Domain\Forum\Tag;
use App\Domain\Forum\TagRepository;

final readonly class CreateTagHandler
{
    public function __construct(
        private TagRepository $tags,
        private Transaction $transaction
    ) {
    }

    public function __invoke(CreateTagCommand $command): void
    {
        $this->transaction->run(
            fn() => $this->tags->add(new Tag($command->name))
        );
    }
}
