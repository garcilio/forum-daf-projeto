<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Persistence\Doctrine;

use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Shared\Exception\EntityNotFound;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

uses(KernelTestCase::class);

it('throws when there is no question with the identifier', function () {
    static::bootKernel();
    $questions = static::getContainer()->get(QuestionRepository::class);

    $questions->withQuestionId(QuestionId::generate());
})->throws(EntityNotFound::class, 'Question is not found.');

it('reads a stored question with its author', function () {
    static::bootKernel();
    $entityManager = static::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);
    $connection = $entityManager->getConnection();
    $connection->beginTransaction();

    try {
        $author = \App\Domain\Identity\User::register(
            'Alice',
            \App\Domain\Identity\User\Email::fromString('alice.repository@example.com'),
            \App\Domain\Identity\User\HashedPassword::fromHash('$2y$04$hash'),
        );
        $entityManager->persist($author);
        $question = \App\Domain\Forum\Question::createFromPost($author, 'A title', 'A body');
        $entityManager->persist($question);
        $entityManager->flush();
        // Forget the instances, so the question and its author come from the database.
        $entityManager->clear();

        $found = static::getContainer()->get(QuestionRepository::class)->withQuestionId($question->questionId());

        expect($found->title())->toBe('A title')
            ->and($found->user()->name())->toBe('Alice')
            ->and($found->user()->userId()->equalsTo($author->userId()))->toBeTrue();
    } finally {
        $connection->rollBack();
    }
});
