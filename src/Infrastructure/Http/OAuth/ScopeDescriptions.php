<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Http\OAuth;

/**
 * ScopeDescriptions
 *
 * Says in plain words what each scope lets an application do, for the consent screen.
 *
 * @package App\Infrastructure\Http\OAuth
 */
final readonly class ScopeDescriptions
{
    private const array DESCRIPTIONS = [
        'profile' => ['Your profile', 'Read your name.', 'profile'],
        'email' => ['Your email address', 'Read the email address you registered with.', 'profile'],
        'forum:read' => ['Read the forum', 'Read questions and answers on your behalf.', 'read'],
        'forum:write' => ['Post to the forum', 'Ask questions, answer and vote on your behalf.', 'write'],
    ];

    /** The icon of a scope this class does not know: the least alarming one. */
    private const string FALLBACK_ICON = 'read';

    /**
     * Describes the scopes an application asked for.
     *
     * @param list<string> $scopes The scope identifiers.
     *
     * @return list<array{id: string, label: string, description: string, icon: string}>
     */
    public function describe(array $scopes): array
    {
        return array_map(
            static fn (string $scope): array => [
                'id' => $scope,
                'label' => self::DESCRIPTIONS[$scope][0] ?? $scope,
                'description' => self::DESCRIPTIONS[$scope][1] ?? 'Access that is not described.',
                // One of: read, write, vote, profile
                'icon' => self::DESCRIPTIONS[$scope][2] ?? self::FALLBACK_ICON,
            ],
            $scopes,
        );
    }
}
