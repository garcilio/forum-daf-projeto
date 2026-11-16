<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Question;

use App\Application\Forum\PostQuestion\PostQuestionCommand;
use App\Application\Forum\PostQuestion\PostQuestionHandler;
use Slick\JSONAPI\Document\DocumentDecoder;
use Slick\JSONAPI\Document\DocumentEncoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PostQuestionController extends AbstractController
{
    #[Route(path: '/api/questions', methods: ['POST'])]
    public function index(
        DocumentEncoder $documentEncoder,
        DocumentDecoder $documentDecoder,
        PostQuestionHandler $postQuestionHandler
    ): Response {

        $command = $documentDecoder->decodeTo(PostQuestionCommand::class);
        $question = $postQuestionHandler($command);
        return new Response(
            $documentEncoder->encode($question),
            Response::HTTP_CREATED,
            [
                'Content-Type' => 'application/vnd.api+json',
                'Cache-Control' => 'no-store',
                'Location' => $this->generateUrl(
                    'api_read_question',
                    ['questionId' => (string) $question->questionId]
                )
            ],
        );
    }
}
