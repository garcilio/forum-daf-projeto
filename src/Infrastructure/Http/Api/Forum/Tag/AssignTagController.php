<?php
declare(strict_types=1);

namespace App\Infrastructure\Http\Api\Forum\Tag;

use App\Application\Forum\AssignTag\AssignTagCommand;
use App\Application\Forum\AssignTag\AssignTagHandler;
use App\Domain\Forum\Question\QuestionId;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Security\SecurityUser;
use Slick\JSONAPI\Document\DocumentDecoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AssignTagController extends AbstractController
{
    #[Route('/api/questions/{questionId}/tags', methods: ['POST'])]
    #[IsGranted('ROLE_OAUTH2_FORUM:WRITE')]
    public function __invoke(
        string $questionId,
        #[CurrentUser] SecurityUser $user,
        DocumentDecoder $decoder,
        AssignTagHandler $handler,
    ): Response {
        $payload = $decoder->decodeTo(AssignTagPayload::class);

        $handler(new AssignTagCommand(
            QuestionId::fromString($questionId),
            $payload->tagId,
            UserId::fromString($user->userId()),
        ));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
