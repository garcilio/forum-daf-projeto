<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\OAuth;

use App\Infrastructure\Http\OAuth\ConsentClient;
use App\Infrastructure\Http\OAuth\ConsentListener;
use App\Infrastructure\Http\OAuth\ScopeDescriptions;
use League\Bundle\OAuth2ServerBundle\Event\AuthorizationRequestResolveEvent;
use League\Bundle\OAuth2ServerBundle\Model\ClientInterface;
use League\Bundle\OAuth2ServerBundle\ValueObject\Scope;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Mockery;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

arch('it is immutable')
    ->expect(ConsentListener::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->requests = Mockery::mock(RequestStack::class);
    $this->csrf = Mockery::mock(CsrfTokenManagerInterface::class);
    $this->twig = Mockery::mock(Environment::class);
    $this->listener = new ConsentListener($this->requests, $this->csrf, $this->twig, new ScopeDescriptions());

    $this->client = Mockery::mock(ClientInterface::class);
    $this->client->shouldReceive('getIdentifier')->andReturn('forum-spa');
    $this->client->shouldReceive('getName')->andReturn('Forum SPA');
    $this->event = new AuthorizationRequestResolveEvent(
        Mockery::mock(AuthorizationRequestInterface::class),
        [new Scope('profile')],
        $this->client,
        Mockery::mock(UserInterface::class),
    );

    $this->current = function (Request $request): void {
        $this->requests->shouldReceive('getCurrentRequest')->andReturn($request);
    };
});

afterEach(fn () => Mockery::close());

it('shows the consent screen when the request is first made', function () {
    ($this->current)(Request::create('/authorize?client_id=forum-spa&state=xyz'));
    $this->csrf->shouldReceive('getToken')->once()->with('oauth_authorize')->andReturn(new CsrfToken('oauth_authorize', 'tok'));
    $this->twig->shouldReceive('render')->once()->with('oauth/authorize.html.twig', [
        'client' => new ConsentClient('forum-spa', 'Forum SPA'),
        'scopes' => [['id' => 'profile', 'label' => 'Your profile', 'description' => 'Read your name.', 'icon' => 'profile']],
        'action' => '/authorize?client_id=forum-spa&state=xyz',
        'csrf_token' => 'tok',
        'error' => null,
    ])->andReturn('<html>consent</html>');

    ($this->listener)($this->event);

    $response = $this->event->getResponse();
    expect($response?->getStatusCode())->toBe(200)
        ->and($response?->getContent())->toBe('<html>consent</html>')
        ->and($response?->headers->get('Content-Security-Policy'))->toBe("frame-ancestors 'none'")
        ->and($response?->headers->get('Cache-Control'))->toContain('no-store');
});

it('approves the authorization when the user allows it', function () {
    ($this->current)(Request::create('/authorize', 'POST', ['decision' => 'approve', '_token' => 'tok']));
    $this->csrf->shouldReceive('isTokenValid')->once()
        ->with(Mockery::on(fn (CsrfToken $t) => $t->getId() === 'oauth_authorize' && $t->getValue() === 'tok'))
        ->andReturnTrue();
    $this->twig->shouldNotReceive('render');

    ($this->listener)($this->event);

    expect($this->event->getAuthorizationResolution())->toBeTrue()
        ->and($this->event->getResponse())->toBeNull();
});

it('denies the authorization when the user refuses it', function () {
    ($this->current)(Request::create('/authorize', 'POST', ['decision' => 'deny', '_token' => 'tok']));
    $this->csrf->shouldReceive('isTokenValid')->once()->andReturnTrue();

    ($this->listener)($this->event);

    expect($this->event->getAuthorizationResolution())->toBeFalse()
        ->and($this->event->getResponse())->toBeNull();
});

it('does not resolve the authorization when the token is not valid', function () {
    ($this->current)(Request::create('/authorize', 'POST', ['decision' => 'approve', '_token' => 'forged']));
    $this->csrf->shouldReceive('isTokenValid')->once()->andReturnFalse();
    $this->csrf->shouldReceive('getToken')->once()->andReturn(new CsrfToken('oauth_authorize', 'fresh'));
    $this->twig->shouldReceive('render')->once()
        ->with('oauth/authorize.html.twig', Mockery::on(fn (array $c) => $c['error'] !== null && $c['csrf_token'] === 'fresh'))
        ->andReturn('<html>again</html>');

    ($this->listener)($this->event);

    expect($this->event->getAuthorizationResolution())->toBeFalse()
        ->and($this->event->getResponse()?->getStatusCode())->toBe(422);
});

it('does not accept a decision it does not know', function () {
    ($this->current)(Request::create('/authorize', 'POST', ['decision' => 'maybe', '_token' => 'tok']));
    $this->csrf->shouldReceive('isTokenValid')->andReturnTrue();
    $this->csrf->shouldReceive('getToken')->once()->andReturn(new CsrfToken('oauth_authorize', 'fresh'));
    $this->twig->shouldReceive('render')->once()->andReturn('<html>again</html>');

    ($this->listener)($this->event);

    expect($this->event->getAuthorizationResolution())->toBeFalse()
        ->and($this->event->getResponse()?->getStatusCode())->toBe(422);
});

it('ignores a decision sent with GET', function () {
    ($this->current)(Request::create('/authorize?decision=approve&_token=tok'));
    $this->csrf->shouldNotReceive('isTokenValid');
    $this->csrf->shouldReceive('getToken')->once()->andReturn(new CsrfToken('oauth_authorize', 'tok'));
    $this->twig->shouldReceive('render')->once()->andReturn('<html>consent</html>');

    ($this->listener)($this->event);

    expect($this->event->getAuthorizationResolution())->toBeFalse()
        ->and($this->event->getResponse()?->getStatusCode())->toBe(200);
});
