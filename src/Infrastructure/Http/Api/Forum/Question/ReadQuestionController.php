<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\QuestionView;
use App\Application\Forum\ReadQuestion\ReadQuestion;
use App\Application\Forum\ReadQuestion\ReadQuestionQuery;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Forum\QuestionRepository;
use Slick\JSONAPI\Document\DocumentEncoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * ReadQuestionController
 *
 * @package App\Infrastructure\Http\Api\Forum\Question
 */
final class ReadQuestionController extends AbstractController
{
    public function __construct(
        private ReadQuestion $questions,
        private DocumentEncoder $documentEncoder
    ) {
    }

    #[Route(path: '/api/questions/{questionId}', name: 'api_read_question', methods: ['GET'])]
    public function handle(string $questionId): Response
    {
        $questionId = QuestionId::fromString($questionId);
        $question = $this->questions->query(new ReadQuestionQuery($questionId));
        return new Response(
            content: $this->documentEncoder->encode($question),
            headers: ['Content-Type' => 'application/vnd.api+json'],
        );
    }
}
