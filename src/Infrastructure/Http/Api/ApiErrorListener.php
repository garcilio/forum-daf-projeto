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
use App\QueryParameterException;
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
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * ApiErrorListener
 *
 * Everything under /api answers errors as a JSON:API error document. It covers the
 * exceptions a request ends with (not found, access denied, the application's own API aware
 * exceptions, the query parameters that are not valid) and the plain 401 the OAuth
 * authenticator returns for a bad token. Other exceptions are left to the framework: a 500
 * must not leak details.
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
            if ($error instanceof QueryParameterException) {
                $member['source'] = ['parameter' => $error->parameter()];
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
        } elseif ($error instanceof HttpExceptionInterface && $error->getPrevious() instanceof ValidationFailedException) {
            $event->setResponse(self::violations($error->getStatusCode(), $error->getPrevious(), $error->getHeaders()));

            return;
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

        return self::response([$error], $status, $headers);
    }

    /**
     * One error for each query parameter the framework refused to bind or that is not valid,
     * saying which one in `source.parameter`, as in `page[size]`. The API binds nothing else
     * with the framework: a request payload is decoded as a JSON:API document.
     *
     * @param array<string, string|list<string|null>> $headers
     */
    private static function violations(int $status, ValidationFailedException $failed, array $headers): JsonResponse
    {
        $errors = [];
        foreach ($failed->getViolations() as $violation) {
            $error = [
                'status' => (string) $status,
                'title' => Response::$statusTexts[$status] ?? 'Error',
                'detail' => (string) $violation->getMessage(),
            ];
            $parameter = self::parameter($violation->getPropertyPath());
            if ($parameter !== '') {
                $error['source'] = ['parameter' => $parameter];
            }
            $errors[] = $error;
        }

        return self::response($errors, $status, $headers);
    }

    /**
     * Turns the path of a property, like `filter.admin`, into the query parameter, `filter[admin]`.
     */
    private static function parameter(string $propertyPath): string
    {
        $members = explode('.', $propertyPath);
        $name = array_shift($members);

        return $name . implode('', array_map(static fn(string $member): string => '[' . $member . ']', $members));
    }

    /**
     * @param list<array<string, mixed>> $errors
     * @param array<string, string|list<string|null>> $headers
     */
    private static function response(array $errors, int $status, array $headers): JsonResponse
    {
        $response = new JsonResponse(
            ['jsonapi' => ['version' => JsonApi::JSON_API_11], 'errors' => $errors],
            $status,
            $headers,
        );
        $response->headers->set('Content-Type', self::CONTENT_TYPE);

        return $response;
    }
}
