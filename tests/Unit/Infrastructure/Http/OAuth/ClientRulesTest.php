<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http\OAuth;

use App\Infrastructure\Http\OAuth\ClientRules;
use InvalidArgumentException;

arch('it is immutable')
    ->expect(ClientRules::class)
    ->toBeFinal()
    ->toBeReadonly();

beforeEach(function () {
    $this->rules = new ClientRules(['profile', 'forum:read']);
});

it('accepts the grant types that are served', function () {
    $this->rules->assertGrantTypes(['authorization_code', 'refresh_token']);

    expect(true)->toBeTrue();
});

it('refuses a grant type that is not served', function (string $grant) {
    expect(fn () => $this->rules->assertGrantTypes([$grant]))
        ->toThrow(InvalidArgumentException::class, 'is not served');
})->with(['client_credentials', 'password', 'implicit', 'made_up']);

it('accepts the scopes that exist', function () {
    $this->rules->assertScopes(['profile', 'forum:read']);

    expect(true)->toBeTrue();
});

it('refuses a scope that does not exist', function () {
    expect(fn () => $this->rules->assertScopes(['profile', 'admin']))
        ->toThrow(InvalidArgumentException::class, 'The scope "admin" does not exist. Use one of: profile, forum:read.');
});

it('accepts a web address and refuses anything else', function () {
    expect($this->rules->webAddress('https://example.com/logo.png', 'logo URL'))->toBe('https://example.com/logo.png')
        ->and(fn () => $this->rules->webAddress('javascript:alert(1)', 'logo URL'))
        ->toThrow(InvalidArgumentException::class, 'The logo URL must be an http or https URL');
});
