<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\Api;

use App\ApiAwareException;
use App\StructuredApiException;
use Slick\JSONAPI\JsonApi;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * ApiErrorListener
 *
 * Everything under /api answers errors as a JSON:API error document. It covers the
 * exceptions a request ends with (not found, access denied, the application's own API aware
 * exceptions) and the plain 401 the OAuth authenticator returns for a bad token. Other
 * exceptions are left to the framework: a 500 must not leak details.
 *
 * @package App\Infrastructure\Http\Api
 */
final readonly class ApiErrorListener
{
    private const string CONTENT_TYPE = 'application/vnd.api+json';
    private const string UNAUTHORIZED_DETAIL = 'A valid access token is required.';
    private const string FORBIDDEN_DETAIL = 'The access token does not allow this request.';

    public function __construct(private TokenStorageInterface $tokens)
    {
    }

    /**
     * Turns the exception of an /api request into an error document.
     */
    #[AsEventListener(event: 'kernel.exception', priority: 10)]
    public function onException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!self::isApi($request)) {
            return;
        }

        $error = $event->getThrowable();
        $headers = [];

        if ($error instanceof ApiAwareException) {
            $status = $error->statusCode();
            $member = ['detail' => $error->details()];
            if ($error->source() !== null) {
                $member['source'] = ['pointer' => $error->source()];
            }
            if ($error instanceof StructuredApiException) {
                $member = ['code' => $error->code(), ...$member, 'meta' => $error->meta()];
            }
        } elseif ($error instanceof AccessDeniedException) {
            if ($this->tokens->getToken()?->getUser() === null) {
                $status = Response::HTTP_UNAUTHORIZED;
                $member = ['detail' => self::UNAUTHORIZED_DETAIL];
                $headers['WWW-Authenticate'] = 'Bearer';
            } else {
                $status = Response::HTTP_FORBIDDEN;
                $member = ['detail' => self::FORBIDDEN_DETAIL];
            }
        } elseif ($error instanceof AuthenticationException) {
            $status = Response::HTTP_UNAUTHORIZED;
            $member = ['detail' => self::UNAUTHORIZED_DETAIL];
            $headers['WWW-Authenticate'] = 'Bearer';
        } elseif ($error instanceof HttpExceptionInterface) {
            $status = $error->getStatusCode();
            $headers = $error->getHeaders();
            $member = ['detail' => $status === Response::HTTP_NOT_FOUND ? 'There is nothing at this address.' : ''];
        } else {
            return;
        }

        $event->setResponse(self::document($status, $member, $headers));
    }

    /**
     * Re-renders the bare 401 the OAuth authenticator returns for a bad or expired token.
     */
    #[AsEventListener(event: 'kernel.response')]
    public function onResponse(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (
            !$event->isMainRequest()
            || !self::isApi($event->getRequest())
            || $response->getStatusCode() !== Response::HTTP_UNAUTHORIZED
            || str_starts_with((string) $response->headers->get('Content-Type'), self::CONTENT_TYPE)
        ) {
            return;
        }

        $event->setResponse(self::document(
            Response::HTTP_UNAUTHORIZED,
            ['detail' => self::UNAUTHORIZED_DETAIL],
            ['WWW-Authenticate' => 'Bearer'],
        ));
    }

    private static function isApi(Request $request): bool
    {
        return str_starts_with($request->getPathInfo(), '/api/') || $request->getPathInfo() === '/api';
    }

    /**
     * @param array<string, mixed> $member The members of the error besides `status` and `title`.
     * @param array<string, string|list<string|null>> $headers
     */
    private static function document(int $status, array $member, array $headers): JsonResponse
    {
        $error = ['status' => (string) $status, 'title' => Response::$statusTexts[$status] ?? 'Error'];
        $error += array_filter($member, static fn(mixed $value): bool => $value !== '');

        $response = new JsonResponse(
            ['jsonapi' => ['version' => JsonApi::JSON_API_11], 'errors' => [$error]],
            $status,
            $headers,
        );
        $response->headers->set('Content-Type', self::CONTENT_TYPE);

        return $response;
    }
}
