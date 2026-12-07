<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Application\Forum\VoteQuestion;

use App\Application\Exception\UniqueConstraintViolation;
use App\Application\Transaction;
use App\Domain\Forum\QuestionRepository;
use App\Domain\Forum\QuestionVote;
use App\Domain\Forum\QuestionVoteRepository;
use App\Domain\Identity\UserRepository;

final readonly class VoteQuestionHandler
{
    public function __construct(
        private QuestionRepository $questions,
        private UserRepository $users,
        private QuestionVoteRepository $votes,
        private Transaction $transaction,
    ) {
    }

    public function __invoke(VoteQuestionCommand $command): void
    {
        $question = $this->questions->withQuestionId($command->questionId);
        if ($question->user()->userId()->equalsTo($command->voterId)) {
            throw new QuestionVoteDenied('A question owner cannot vote on their own question.');
        }

        $voter = $this->users->withUserId($command->voterId);
        $vote = QuestionVote::create($question, $voter, $command->intention);

        if ($this->votes->hasVote($question, $voter)) {
            throw new QuestionAlreadyVoted('The user has already voted on this question.');
        }

        try {
            $this->transaction->run(function () use ($question, $voter, $vote, $command): void {
                $this->votes->add($vote);
                $question->addVote($command->intention);
            });
        } catch (UniqueConstraintViolation $violation) {
            throw new QuestionAlreadyVoted('The user has already voted on this question.', previous: $violation);
        }
    }
}