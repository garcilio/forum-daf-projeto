<?php

declare(strict_types=1);

namespace App\Domain\Forum;

interface TagRepository
{
    public function add(Tag $tag): Tag;

    public function withId(int $id): Tag;
}
