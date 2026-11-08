<?php

/**
 * This file is part of forum-daf
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\AppDomainException;
use App\Domain\Identity\User\UserId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\GuidType;

use function get_debug_type;
use function is_string;

/**
 * Maps a {@see UserId} to a UUID column (native UUID on PostgreSQL).
 *
 * @package App\Infrastructure\Persistence\Doctrine\Type
 */
final class UserIdType extends GuidType
{
    public const string NAME = 'user_id';

    /**
     * @inheritDoc
     */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof UserId) {
            throw InvalidType::new($value, self::NAME, [UserId::class, 'null']);
        }

        return $value->value();
    }

    /**
     * @inheritDoc
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?UserId
    {
        if ($value === null || $value instanceof UserId) {
            return $value;
        }

        if (!is_string($value)) {
            throw ValueNotConvertible::new(get_debug_type($value), self::NAME);
        }

        try {
            return UserId::fromString($value);
        } catch (AppDomainException $exception) {
            throw ValueNotConvertible::new($value, self::NAME, null, $exception);
        }
    }
}
