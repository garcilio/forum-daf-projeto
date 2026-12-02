<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Forum\CreateThread\CreateThreadCommand;
use App\Application\Forum\CreateThread\CreateThreadHandler;
use App\Application\Forum\GetThread\GetThreadHandler;
use App\Application\Forum\GetThread\GetThreadQuery;
use App\Application\Forum\ListThreads\ListThreadsHandler;
use App\Domain\Identity\User\UserId;
use App\Infrastructure\Http\Thread\ThreadFormData;
use App\Infrastructure\Http\Thread\ThreadFormType;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * ThreadController
 *
 * @package App\Infrastructure\Http
 */
final class ThreadController extends AbstractController
{
    /**
     * Lists all threads, most recently created first.
     *
     * @param ListThreadsHandler $listThreads The use case that lists the threads.
     *
     * @return Response The rendered thread list.
     */
    #[Route('/threads', name: 'app_threads', methods: ['GET'])]
    public function index(ListThreadsHandler $listThreads): Response
    {
        return $this->render('forum/index.html.twig', [
            'threads' => $listThreads(),
        ]);
    }

    /**
     * Shows the form for creating a thread and creates it when the form is submitted.
     *
     * @param Request $request The current request.
     * @param CreateThreadHandler $createThread The use case that creates the thread.
     * @param SecurityUser $user The signed in user, who becomes the thread's author.
     *
     * @return Response The form, or a redirect to the new thread once it is created.
     */
    #[Route('/threads/new', name: 'app_thread_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(
        Request $request,
        CreateThreadHandler $createThread,
        #[CurrentUser] SecurityUser $user,
    ): Response {
        $form = $this->createForm(ThreadFormType::class, new ThreadFormData());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var ThreadFormData $data */
            $data = $form->getData();

            $thread = $createThread(new CreateThreadCommand(
                (string) $data->title,
                (string) $data->content,
                UserId::fromString($user->userId()),
            ));

            $this->addFlash('success', 'Your question was posted.');

            return $this->redirectToRoute('app_thread_show', ['id' => $thread->id]);
        }

        return $this->render('forum/new.html.twig', [
            'threadForm' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /**
     * Shows a single thread.
     *
     * @param string $id The thread identifier.
     * @param GetThreadHandler $getThread The use case that shows the thread.
     *
     * @return Response The rendered thread.
     *
     * @throws NotFoundHttpException When there is no thread with that identifier.
     */
    #[Route('/threads/{id}', name: 'app_thread_show', methods: ['GET'])]
    public function show(string $id, GetThreadHandler $getThread): Response
    {
        $thread = $getThread(new GetThreadQuery($id));

        if ($thread === null) {
            throw new NotFoundHttpException('There is no thread with that identifier.');
        }

        return $this->render('forum/show.html.twig', [
            'thread' => $thread,
        ]);
    }
}
