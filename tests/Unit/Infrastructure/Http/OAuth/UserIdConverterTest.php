<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\OAuth;

use App\Infrastructure\Http\OAuth\UserIdConverter;
use App\Infrastructure\Security\SecurityUser;
use League\Bundle\OAuth2ServerBundle\Converter\UserConverter;
use League\Bundle\OAuth2ServerBundle\Converter\UserConverterInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;

arch('it is immutable')
    ->expect(UserIdConverter::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->converter = new UserIdConverter(new UserConverter());
});

it('is the bundle user converter', function () {
    expect($this->converter)->toBeInstanceOf(UserConverterInterface::class);
});

it('uses the domain user id as the subject of the token', function () {
    $user = new SecurityUser('0199c4a0-0000-7000-8000-000000000001', 'John Doe', 'john.doe@example.com', 'hash');

    expect($this->converter->toLeague($user)->getIdentifier())->toBe('0199c4a0-0000-7000-8000-000000000001');
});

it('leaves other users to the bundle converter', function () {
    expect($this->converter->toLeague(new InMemoryUser('john', null))->getIdentifier())->toBe('john');
});
