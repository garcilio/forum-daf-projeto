<?php

declare(strict_types=1);

namespace App\Application\Forum\CreateTag;

final readonly class CreateTagCommand
{
    public function __construct(
        public string $name
    ) {
    }
}
