<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Forum;

use App\Application\Forum\ListQuestions\QuestionList;
use App\Application\Forum\ListQuestions\QuestionListQuery;
use App\Application\Forum\QuestionReader;
use App\Application\Forum\QuestionView;
use App\Application\Forum\ReadQuestion\ReadQuestion;
use App\Application\Identity\UserView;
use App\Application\Shared\Page;
use App\Application\Shared\Pagination;
use App\Domain\Forum\Question;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\User\Email;
use App\Domain\Identity\User\HashedPassword;
use App\Domain\Identity\User\UserId;
use App\Domain\Identity\UserRepository;
use App\Domain\Shared\Exception\EntityNotFound;
use App\Infrastructure\Security\SecurityUser;
use App\Infrastructure\Security\SecurityUserProvider;
use Mockery;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/*
 * What the functional tests of the forum pages share: questions to show, a list of questions
 * that answers with them, and a signed in user. Load it with require_once from the test files.
 */

function questionView(string $title, string $author = 'Alice', string $body = 'The body of the question.'): QuestionView
{
    return new QuestionView(
        Question\QuestionId::generate(),
        $title,
        $body,
        new UserView(UserId::generate(), $author, Email::fromString('author@example.com')),
        '2026-11-20T10:30:00+00:00',
    );
}

/**
 * Makes the lists of questions answer every search with the page, instead of reading the
 * database, and remember the queries they were asked.
 *
 * @param list<QuestionListQuery> $asked Gets the queries the reader is asked.
 */
function listQuestionsFrom(KernelBrowser $browser, Page $page, array &$asked = []): void
{
    $browser->disableReboot();
    $reader = Mockery::mock(QuestionReader::class);
    $reader->shouldReceive('search')->andReturnUsing(function (QuestionListQuery $query) use ($page, &$asked): Page {
        $asked[] = $query;

        return $page;
    });
    $browser->getContainer()->set(QuestionList::class, new QuestionList($reader));
}

/**
 * Signs in a user, refreshed on every request from a repository double instead of the database.
 */
function signInForumUser(KernelBrowser $browser): UserId
{
    $browser->disableReboot();
    $me = UserId::generate();
    $browser->loginUser(new SecurityUser($me->value(), 'Me', 'me@example.com', 'hash', ['ROLE_USER']));

    $user = Mockery::mock(User::class);
    $user->shouldReceive('userId')->andReturn($me);
    $user->shouldReceive('name')->andReturn('Me');
    $user->shouldReceive('email')->andReturn(Email::fromString('me@example.com'));
    $user->shouldReceive('password')->andReturn(HashedPassword::fromHash('hash'));
    $user->shouldReceive('isAdmin')->andReturn(false);
    $user->shouldReceive('isBanned')->andReturn(false);
    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('findById')->andReturn($user);
    $users->shouldReceive('findByEmail')->andReturn($user);
    $browser->getContainer()->set(SecurityUserProvider::class, new SecurityUserProvider($users));

    return $me;
}
