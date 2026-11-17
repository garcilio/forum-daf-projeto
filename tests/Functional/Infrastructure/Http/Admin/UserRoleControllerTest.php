<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Admin;

use App\Domain\Identity\Exception\BannedUserCannotBePromoted;
use App\Domain\Identity\User\UserId;
use Mockery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/EditUserHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

it('promotes a user from the edit page and goes back to it', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldReceive('promote')->once()->andReturnSelf();
    $target->shouldNotReceive('demote');

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $browser->submit($crawler->selectButton('Promote to administrator')->form());

    expect($browser->getResponse()->isRedirect('/admin/users/' . $id->value() . '/edit'))->toBeTrue()
        ->and($browser->followRedirect()->filter('.flashes')->text())->toContain('The user was promoted.');
});

it('demotes an admin from the edit page and goes back to it', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN'], targetIsAdmin: true);
    $target->shouldReceive('demote')->once()->andReturnSelf();
    $target->shouldNotReceive('promote');

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $browser->submit($crawler->selectButton('Demote to user')->form());

    expect($browser->getResponse()->isRedirect('/admin/users/' . $id->value() . '/edit'))->toBeTrue()
        ->and($browser->followRedirect()->filter('.flashes')->text())->toContain('The user was demoted.');
});

it('offers the promotion to who is not an admin', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN']);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($crawler->filter('form[action$="/promote"]')->count())->toBe(1)
        ->and($crawler->filter('form[action$="/demote"]')->count())->toBe(0);
});

it('offers the demotion to who is an admin', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN'], targetIsAdmin: true);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($crawler->filter('form[action$="/demote"]')->count())->toBe(1)
        ->and($crawler->filter('form[action$="/promote"]')->count())->toBe(0);
});

it('does not let an admin change their own role', function () {
    $browser = static::createClient();
    [$id, $me] = editBrowser($browser, ['ROLE_ADMIN'], targetIsAdmin: true, editMyself: true);
    $me->shouldNotReceive('demote');
    $me->shouldNotReceive('promote');

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    expect($crawler->filter('form[action$="/demote"]')->count())->toBe(0)
        ->and($crawler->filter('button[disabled]')->text())->toBe('Demote to user');

    // The page is not the security boundary: a request made by hand is refused too.
    $token = csrfToken($browser, 'user_demote_' . $id->value());
    $browser->request('POST', '/admin/users/' . $id->value() . '/demote', ['_token' => $token]);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('does not promote a banned user and says why on the edit page', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldReceive('promote')->once()->andThrow(BannedUserCannotBePromoted::withIdentifier($id->value()));

    // The page does not offer the promotion of a banned user, but it is not the security boundary.
    $token = csrfToken($browser, 'user_promote_' . $id->value());
    $browser->request('POST', '/admin/users/' . $id->value() . '/promote', ['_token' => $token]);

    expect($browser->getResponse()->isRedirect('/admin/users/' . $id->value() . '/edit'))->toBeTrue()
        ->and($browser->followRedirect()->filter('.flash--error')->text())
        ->toContain('is banned and cannot be promoted.');
});

it('refuses a request with a token that is not valid', function (string $action) {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldNotReceive('promote');
    $target->shouldNotReceive('demote');

    $browser->request('POST', '/admin/users/' . $id->value() . '/' . $action, ['_token' => 'forged']);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
})->with(['promote', 'demote']);

it('does not find a user that does not exist', function (string $action) {
    $browser = static::createClient();
    editBrowser($browser, ['ROLE_ADMIN']);
    $unknown = UserId::generate()->value();
    $token = csrfToken($browser, "user_{$action}_{$unknown}");

    $browser->request('POST', "/admin/users/{$unknown}/{$action}", ['_token' => $token]);

    expect($browser->getResponse()->getStatusCode())->toBe(404);
})->with(['promote', 'demote']);

it('forbids the users that are not admins', function (string $action) {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_USER']);

    $browser->request('POST', '/admin/users/' . $id->value() . '/' . $action);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
})->with(['promote', 'demote']);

it('sends who is not signed in to the login', function (string $action) {
    $browser = static::createClient();

    $browser->request('POST', '/admin/users/' . UserId::generate()->value() . '/' . $action);

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toContain('/login');
})->with(['promote', 'demote']);

it('does not accept the action by GET', function (string $action) {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN']);

    $browser->request('GET', '/admin/users/' . $id->value() . '/' . $action);

    expect($browser->getResponse()->getStatusCode())->toBe(405);
})->with(['promote', 'demote']);
