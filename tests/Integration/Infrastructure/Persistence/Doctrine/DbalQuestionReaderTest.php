<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Persistence\Doctrine;

use App\Application\Forum\ListQuestions\QuestionFilter;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Forum\QuestionView;
use App\Application\Shared\PageRequest;
use App\Domain\Forum\Question;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Infrastructure\Persistence\Doctrine\DbalQuestionReader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Runs against the real "app_test" database: bin/console doctrine:database:create --env=test
 * and doctrine:migrations:migrate --env=test prepare it. Every test is rolled back.
 */
uses(KernelTestCase::class);

/**
 * @param iterable<QuestionView> $views
 *
 * @return list<string>
 */
function readTitles(iterable $views): array
{
    $titles = array_map(static fn (QuestionView $view): string => $view->title, [...$views]);
    sort($titles);

    return $titles;
}

beforeEach(function () {
    static::bootKernel();

    $entityManager = static::getContainer()->get(EntityManagerInterface::class);
    $this->connection = $entityManager->getConnection();
    $this->connection->beginTransaction();
    // The list shows every question there is: start from none (rolled back after the test).
    $this->connection->executeStatement('DELETE FROM questions');

    $register = function (string $name, string $email) use ($entityManager): User {
        $user = User::register($name, Email::fromString($email), HashedPassword::fromHash('$2y$04$hash'));
        $entityManager->persist($user);

        return $user;
    };
    $this->alice = $register('Alice', 'alice.questions@example.com');
    $this->bob = $register('Bob', 'bob.questions@example.com');

    foreach ([
        [$this->alice, 'How to install Symfony?', 'I run composer and nothing happens.'],
        [$this->alice, 'Doctrine migrations', 'Where do I put a SYMFONY migration?'],
        [$this->bob, 'Pest or PHPUnit', 'Which one runs faster?'],
        [$this->bob, '100% coverage', 'Is it worth it?'],
        [$this->bob, 'snake_case names', 'Or camelCase?'],
    ] as [$user, $title, $body]) {
        $entityManager->persist(Question::createFromPost($user, $title, $body));
    }
    $entityManager->flush();
    $entityManager->clear();

    $this->reader = new DbalQuestionReader($this->connection);
});

afterEach(function () {
    if ($this->connection->isTransactionActive()) {
        $this->connection->rollBack();
    }
});

it('lists every question when there is no filter', function () {
    $page = $this->reader->search(new QuestionListQuery());

    expect([...$page])->toHaveCount(5)
        ->and($page->pagination()->total)->toBe(5);
});

it('finds the text in the title or in the body, whatever its case', function () {
    $page = $this->reader->search(new QuestionListQuery(filter: new QuestionFilter('symfony')));

    expect(readTitles($page))->toBe(['Doctrine migrations', 'How to install Symfony?'])
        ->and($page->pagination()->total)->toBe(2);
});

it('takes % and _ in the text as plain characters', function (string $text, string $title) {
    $page = $this->reader->search(new QuestionListQuery(filter: new QuestionFilter($text)));

    expect(readTitles($page))->toBe([$title]);
})->with([
    'percent' => ['0%', '100% coverage'],
    'underscore' => ['e_c', 'snake_case names'],
]);

it('lists only the questions of the owner', function () {
    $page = $this->reader->search(new QuestionListQuery(filter: new QuestionFilter(owner: $this->alice->userId())));

    expect(readTitles($page))->toBe(['Doctrine migrations', 'How to install Symfony?'])
        ->and($page->pagination()->total)->toBe(2);
});

it('combines the text and the owner', function () {
    $filter = new QuestionFilter('symfony', $this->bob->userId());
    $page = $this->reader->search(new QuestionListQuery(filter: $filter));

    expect([...$page])->toBe([])
        ->and($page->pagination()->total)->toBe(0);
});

it('counts every matching question, not only the ones on the page', function () {
    $page = $this->reader->search(new QuestionListQuery(new PageRequest(1, 1), new QuestionFilter(owner: $this->bob->userId())));

    expect([...$page])->toHaveCount(1)
        ->and($page->pagination()->total)->toBe(3);
});
