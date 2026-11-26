<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Ramsey\Uuid\Uuid;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;

/**
 * Creates the first administrator, so that a fresh installation can be managed from the
 * administration pages: it signs in with {@see self::EMAIL} and {@see self::PASSWORD}.
 *
 * Unlike the demo seed, it runs in every environment: whoever installs the application needs it.
 * The password is public, so change it from "My account" right after the first sign in.
 *
 * When a user already has the email address, nothing changes: the migration never overwrites the
 * password or the role of an existing account.
 */
final class Version20261126173720 extends AbstractMigration
{
    private const string NAME = 'admin';
    private const string EMAIL = 'admin@example.org';
    private const string PASSWORD = '!Changeme!';

    public function getDescription(): string
    {
        return 'Create the first administrator (admin@example.org)';
    }

    public function up(Schema $schema): void
    {
        // The hasher "auto" of the application starts with this one, with the same default cost:
        // the hash is accepted at the sign in, and it does not need a rehash.
        $password = (new NativePasswordHasher())->hash(self::PASSWORD);

        // The email address is unique: an existing account keeps its password and its role.
        $this->addSql(
            'INSERT INTO users (id, name, email, password, admin, banned) VALUES (?, ?, ?, ?, true, false)
             ON CONFLICT (email) DO NOTHING',
            [Uuid::uuid7()->toString(), self::NAME, self::EMAIL, $password],
        );
    }

    /**
     * Removes the administrator and every question it posted: a question cannot outlive its author.
     */
    public function down(Schema $schema): void
    {
        $this->addSql(
            'DELETE FROM questions WHERE user_id IN (SELECT id FROM users WHERE email = ?)',
            [self::EMAIL],
        );
        $this->addSql('DELETE FROM users WHERE email = ?', [self::EMAIL]);
    }
}
