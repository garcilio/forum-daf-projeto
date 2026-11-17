<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Functional\Infrastructure\Http\Admin;

use App\Domain\Identity\Exception\InvalidBanReason;
use App\Domain\Identity\User\UserId;
use Mockery;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

require_once __DIR__ . '/EditUserHelpers.php';

uses(WebTestCase::class);

afterEach(fn () => Mockery::close());

const REASON = 'Spamming the forum with the same advert, again and again.';

it('offers the ban, with a reason, on the edit page of a user that is not banned', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN']);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($crawler->filter('form[action="/admin/users/' . $id->value() . '/ban"]')->count())->toBe(1)
        ->and($crawler->filter('textarea[name="reason"][required][minlength="10"]')->count())->toBe(1)
        ->and($crawler->filter('form[action$="/ban"] input[name="_token"]')->count())->toBe(1)
        ->and($crawler->filter('form[action$="/ban"] button[type="submit"]')->text())->toBe('Ban permanently')
        ->and($crawler->filter('.ban-record')->count())->toBe(0);
});

it('asks to confirm the ban before it is sent', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN']);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $form = $crawler->filter('form[action$="/ban"]');

    expect($form->attr('data-confirm'))->toContain("won't be able to sign in again")
        ->and($form->attr('data-confirm-title'))->toBe('Ban Alice permanently?')
        ->and($form->attr('data-confirm-accept'))->toBe('Ban permanently')
        ->and($crawler->filter('dialog#confirm-dialog')->count())->toBe(1);
});

it('bans a user from the edit page and goes back to it', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldReceive('ban')->once()->with(REASON)->andReturnSelf();

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $form = $crawler->selectButton('Ban permanently')->form(['reason' => REASON]);
    $browser->submit($form);

    expect($browser->getResponse()->isRedirect('/admin/users/' . $id->value() . '/edit'))->toBeTrue()
        ->and($browser->followRedirect()->filter('.flashes')->text())->toContain('The user was banned.');
});

it('does not ban a user for a reason that is not valid, and says why on the same page', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldReceive('ban')->once()->with('too short')->andThrow(InvalidBanReason::tooShort('reason'));

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    $crawler = $browser->submit($crawler->selectButton('Ban permanently')->form(['reason' => 'too short']));

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($crawler->filter('.field--invalid .field__errors')->text())
        ->toBe('The reason for the ban must be at least 10 characters long.')
        // What was typed is not lost, and the rest of the page is still there.
        ->and($crawler->filter('textarea[name="reason"]')->text())->toBe('too short')
        ->and($crawler->filter('h1')->text())->toBe('Alice')
        ->and($crawler->filter('input[name="user_details_form[email]"]')->attr('value'))->toBe('alice@example.com')
        ->and($crawler->filter('.flash--success')->count())->toBe(0);
});

it('shows the ban, with its reason and date, instead of the form of a banned user', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN'], targetIsBanned: true);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($crawler->filter('form[action$="/ban"]')->count())->toBe(0)
        ->and($crawler->filter('.ban-record strong')->text())->toBe('Banned permanently')
        ->and($crawler->filter('.ban-record .text-muted')->text())->toContain('Nov 12, 2026')
        ->and($crawler->filter('.ban-record__reason')->text())->toBe('Spamming the forum')
        ->and($crawler->filter('.badge--danger')->text())->toBe('Banned');
});

it('does not offer the promotion of a banned user', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN'], targetIsBanned: true);

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($crawler->filter('form[action$="/promote"]')->count())->toBe(0)
        ->and($crawler->filter('form[action$="/demote"]')->count())->toBe(0);
});

it('does not let the reason of a ban put markup on the page', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN'], targetIsBanned: true, banReason: '<script>alert(1)</script> spamming');

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');

    expect($crawler->filter('.ban-record__reason script')->count())->toBe(0)
        ->and($crawler->filter('.ban-record__reason')->text())->toBe('<script>alert(1)</script> spamming');
});

it('does not let an admin ban themselves', function () {
    $browser = static::createClient();
    [$id, $me] = editBrowser($browser, ['ROLE_ADMIN'], targetIsAdmin: true, editMyself: true);
    $me->shouldNotReceive('ban');

    $crawler = $browser->request('GET', '/admin/users/' . $id->value() . '/edit');
    expect($crawler->filter('form[action$="/ban"]')->count())->toBe(0)
        ->and($crawler->filter('.danger-zone button[disabled]')->text())->toBe('Ban permanently')
        ->and($crawler->filter('.danger-zone')->text())->toContain("You can't ban your own account.");

    // The page is not the security boundary: a request made by hand is refused too.
    $token = csrfToken($browser, 'user_ban_' . $id->value());
    $browser->request('POST', '/admin/users/' . $id->value() . '/ban', ['_token' => $token, 'reason' => REASON]);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('refuses a request with a token that is not valid', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldNotReceive('ban');

    $browser->request('POST', '/admin/users/' . $id->value() . '/ban', ['_token' => 'forged', 'reason' => REASON]);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('does not find a user that does not exist', function () {
    $browser = static::createClient();
    editBrowser($browser, ['ROLE_ADMIN']);
    $unknown = UserId::generate()->value();
    $token = csrfToken($browser, 'user_ban_' . $unknown);

    $browser->request('POST', "/admin/users/{$unknown}/ban", ['_token' => $token, 'reason' => REASON]);

    expect($browser->getResponse()->getStatusCode())->toBe(404);
});

it('does not find a user whose identifier is not one', function () {
    $browser = static::createClient();
    editBrowser($browser, ['ROLE_ADMIN']);
    $token = csrfToken($browser, 'user_ban_not-an-id');

    $browser->request('POST', '/admin/users/not-an-id/ban', ['_token' => $token, 'reason' => REASON]);

    expect($browser->getResponse()->getStatusCode())->toBe(404);
});

it('takes a missing reason as a blank one', function () {
    $browser = static::createClient();
    [$id, $target] = editBrowser($browser, ['ROLE_ADMIN']);
    $target->shouldReceive('ban')->once()->with('')->andThrow(InvalidBanReason::blank('reason'));
    $token = csrfToken($browser, 'user_ban_' . $id->value());

    $browser->request('POST', '/admin/users/' . $id->value() . '/ban', ['_token' => $token]);

    expect($browser->getResponse()->getStatusCode())->toBe(422)
        ->and($browser->getCrawler()->filter('.field__errors')->text())->toBe('The reason for the ban cannot be blank.');
});

it('forbids the users that are not admins', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_USER']);

    $browser->request('POST', '/admin/users/' . $id->value() . '/ban', ['reason' => REASON]);

    expect($browser->getResponse()->getStatusCode())->toBe(403);
});

it('sends who is not signed in to the login', function () {
    $browser = static::createClient();

    $browser->request('POST', '/admin/users/' . UserId::generate()->value() . '/ban', ['reason' => REASON]);

    expect($browser->getResponse()->isRedirect())->toBeTrue()
        ->and($browser->getResponse()->headers->get('Location'))->toContain('/login');
});

it('does not accept the ban by GET', function () {
    $browser = static::createClient();
    [$id] = editBrowser($browser, ['ROLE_ADMIN']);

    $browser->request('GET', '/admin/users/' . $id->value() . '/ban');

    expect($browser->getResponse()->getStatusCode())->toBe(405);
});
