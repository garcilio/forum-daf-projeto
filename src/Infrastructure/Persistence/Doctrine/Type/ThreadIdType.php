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
use App\Domain\Forum\Thread\ThreadId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\GuidType;

use function get_debug_type;
use function is_string;

/**
 * Maps a {@see ThreadId} to a UUID column (native UUID on PostgreSQL).
 *
 * @package App\Infrastructure\Persistence\Doctrine\Type
 */
final class ThreadIdType extends GuidType
{
    public const string NAME = 'thread_id';

    /**
     * @inheritDoc
     */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof ThreadId) {
            throw InvalidType::new($value, self::NAME, [ThreadId::class, 'null']);
        }

        return $value->value();
    }

    /**
     * @inheritDoc
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?ThreadId
    {
        if ($value === null || $value instanceof ThreadId) {
            return $value;
        }

        if (!is_string($value)) {
            throw ValueNotConvertible::new(get_debug_type($value), self::NAME);
        }

        try {
            return ThreadId::fromString($value);
        } catch (AppDomainException $exception) {
            throw ValueNotConvertible::new($value, self::NAME, null, $exception);
        }
    }
}
