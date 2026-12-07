<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Ramsey\Uuid\Uuid;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;

/**
 * Seeds the database with data to try the application out: 10 users and 30 questions.
 *
 * Every user signs in with the email address in {@see self::USERS} and the password in
 * {@see self::PASSWORD}. Each question is posted by a user picked at random, so a user can end up
 * with no question at all, and the distribution changes every time the migration runs.
 *
 * Because the credentials are public, the seed is only loaded in the "dev" environment. It must not
 * reach "prod", and it must not reach "test" either: the integration tests start from an empty
 * "users" table (DELETE FROM users), which the questions would block.
 */
final class Version20261119000056 extends AbstractMigration
{
    /** The password of every seeded user. */
    private const string PASSWORD = 'Password123!';

    /** The gap between two consecutive questions, so that they all have a different creation date. */
    private const int HOURS_BETWEEN_QUESTIONS = 7;

    /** @var array<string, string> The email address of each user, by name. */
    private const array USERS = [
        'Alice Johnson' => 'alice.johnson@example.com',
        'Bob Smith' => 'bob.smith@example.com',
        'Carol Williams' => 'carol.williams@example.com',
        'David Brown' => 'david.brown@example.com',
        'Emma Davis' => 'emma.davis@example.com',
        'Frank Miller' => 'frank.miller@example.com',
        'Grace Wilson' => 'grace.wilson@example.com',
        'Henry Moore' => 'henry.moore@example.com',
        'Isabella Taylor' => 'isabella.taylor@example.com',
        'Jack Anderson' => 'jack.anderson@example.com',
    ];

    /** @var list<array{title: string, body: string}> */
    private const array QUESTIONS = [
        [
            'title' => 'What is the practical difference between strong and eventual consistency?',
            'body' => 'Our team keeps hearing that eventual consistency is good enough for most web applications. '
                . 'Which features genuinely need strong consistency, and which ones can tolerate stale reads '
                . 'for a few seconds without users noticing?',
        ],
        [
            'title' => 'How should I apply the CAP theorem when the network is rarely partitioned?',
            'body' => 'Most explanations of CAP force a choice between consistency and availability, but '
                . 'partitions are rare in our single-region deployment. Is the PACELC formulation a better way '
                . 'to reason about the trade-off between latency and consistency during normal operation?',
        ],
        [
            'title' => 'When should I choose Raft over Paxos for consensus?',
            'body' => 'We need a replicated configuration store and are comparing existing implementations. '
                . 'Raft is often described as easier to understand, but does it give up anything in terms of '
                . 'performance or flexibility compared with Multi-Paxos?',
        ],
        [
            'title' => 'How does consistent hashing reduce data movement when nodes join or leave?',
            'body' => 'With a plain modulo scheme, adding a node reshuffles almost every key. I understand that '
                . 'a hash ring fixes this, but I do not see why virtual nodes are needed to keep the load '
                . 'balanced.',
        ],
        [
            'title' => 'Is two-phase commit still a good idea across microservices?',
            'body' => 'A legacy module relies on XA transactions to update two databases atomically. As we split '
                . 'it into services, should we keep two-phase commit, or accept the blocking and the '
                . 'coordinator failure risks and move to another approach?',
        ],
        [
            'title' => 'How do I design a saga when a compensating transaction can also fail?',
            'body' => 'Our order workflow reserves stock, charges the customer, and books a shipment. If the '
                . 'shipment fails we must refund the payment and release the stock, but those compensations '
                . 'can fail as well. How do I make them retryable and observable?',
        ],
        [
            'title' => 'What does exactly-once delivery really mean in a message broker?',
            'body' => 'The documentation of our broker advertises exactly-once semantics, yet consumers still '
                . 'seem to receive duplicates after a crash. Is exactly-once only achievable end to end, with '
                . 'idempotent consumers?',
        ],
        [
            'title' => 'How can I make a payment API idempotent?',
            'body' => 'Mobile clients retry requests when the connection drops, and we have charged some '
                . 'customers twice. I am considering an idempotency key header stored together with the '
                . 'response. How long should the keys be kept, and what happens with concurrent requests that '
                . 'share the same key?',
        ],
        [
            'title' => 'What are the trade-offs between leader-based and leaderless replication?',
            'body' => 'We are evaluating a Dynamo-style store against a primary and replica relational setup. '
                . 'How do quorum reads and writes compare with a single leader regarding write availability, '
                . 'conflict resolution, and operational complexity?',
        ],
        [
            'title' => 'How do I choose a partition key for a sharded database?',
            'body' => 'Our orders table is growing fast and we plan to shard it. Sharding by customer '
                . 'identifier keeps the data of a customer together, but a few very large customers could '
                . 'create hot shards. What should I look at before deciding?',
        ],
        [
            'title' => 'Why do logical clocks matter if all servers use NTP?',
            'body' => 'Synchronized clocks still drift by several milliseconds, and events on different machines '
                . 'can end up with timestamps in the wrong order. When do Lamport or vector clocks become '
                . 'necessary to order events correctly?',
        ],
        [
            'title' => 'How does a circuit breaker differ from retrying with exponential backoff?',
            'body' => 'Both patterns are recommended for calling unreliable services, and I am not sure when to '
                . 'combine them. Can retries make an outage worse, and how does the breaker prevent that?',
        ],
        [
            'title' => 'When is a service mesh worth the operational overhead?',
            'body' => 'A service mesh promises mutual TLS, retries, and traffic shaping without changing '
                . 'application code. For a platform with about fifteen services, is the added complexity of '
                . 'sidecars and a control plane justified?',
        ],
        [
            'title' => 'How do I propagate distributed tracing context through a message queue?',
            'body' => 'Our traces break whenever a request crosses an asynchronous boundary, so we cannot see how '
                . 'long a message waited before being processed. Should the trace context travel in the '
                . 'message headers, and how should the consumer link its span to the producer?',
        ],
        [
            'title' => 'What is the difference between a distributed lock and leader election?',
            'body' => 'We use a lock in a coordination service so that only one worker runs a nightly job. After '
                . 'a long garbage collection pause, two workers believed they held the lock. Do fencing '
                . 'tokens solve this problem?',
        ],
        [
            'title' => 'How can I apply backpressure when a consumer is slower than its producer?',
            'body' => 'A producer publishes events much faster than a downstream service can process them, and '
                . 'the queue grows without limit. What are the options between dropping messages, blocking '
                . 'the producer, and scaling out the consumers?',
        ],
        [
            'title' => 'Should microservices share a database or own their data?',
            'body' => 'Several of our services read the same tables because it is the quickest way to share '
                . 'data. What problems should we expect as the services evolve independently, and what is a '
                . 'realistic migration path toward one database per service?',
        ],
        [
            'title' => 'How do I evolve a message schema without breaking old consumers?',
            'body' => 'Producers and consumers are deployed at different times, so a field change can break '
                . 'consumers that have not been updated yet. Which compatibility rules, backward or forward, '
                . 'should a schema registry enforce?',
        ],
        [
            'title' => 'What is the outbox pattern and what problem does it solve?',
            'body' => 'My service updates its database and then publishes an event, but a crash between the two '
                . 'steps leaves the system inconsistent. How does writing the event to an outbox table in the '
                . 'same transaction help, and how is that table published reliably?',
        ],
        [
            'title' => 'How do CRDTs achieve convergence without coordination?',
            'body' => 'I read that conflict-free replicated data types let replicas accept writes independently '
                . 'and still end up in the same state. What properties must the merge function have, and what '
                . 'are the limits of this approach for application data?',
        ],
        [
            'title' => 'What is the best way to do service discovery on a container platform?',
            'body' => 'Instances start and stop all the time, and their addresses change. Should we use '
                . 'client-side discovery with a registry, DNS-based discovery, or leave it to the built-in '
                . 'load balancing of the orchestrator?',
        ],
        [
            'title' => 'How do I choose between REST, gRPC, and GraphQL for internal service calls?',
            'body' => 'Our services currently talk to each other over JSON and HTTP, and latency is starting to '
                . 'matter. What are the practical costs of moving to gRPC, and does GraphQL make sense outside '
                . 'of public APIs?',
        ],
        [
            'title' => 'How can I implement rate limiting across several API gateway instances?',
            'body' => 'A counter per instance lets clients exceed their quota whenever the load balancer spreads '
                . 'their requests. Is a shared counter in a fast store the usual solution, and how much '
                . 'accuracy do we lose with approximate algorithms?',
        ],
        [
            'title' => 'What is the difference between event sourcing and change data capture?',
            'body' => 'Both approaches produce a stream of changes, but they seem to start from opposite ends. '
                . 'When is it better to store events as the source of truth, and when is it enough to capture '
                . 'the changes of an existing relational database?',
        ],
        [
            'title' => 'How do I keep a cache consistent with the database across multiple nodes?',
            'body' => 'Each application node has a local cache, and users sometimes see stale data right after '
                . 'an update. What are the trade-offs between short expiration times, explicit invalidation '
                . 'messages, and a shared cache, and how do I avoid a stampede when a hot key expires?',
        ],
        [
            'title' => 'How can I run zero-downtime database migrations during a rolling deployment?',
            'body' => 'During a rolling deployment the old and the new version of the application run side by '
                . 'side against the same schema. Is the expand and contract approach the right way to rename '
                . 'a column safely?',
        ],
        [
            'title' => 'How do I guarantee read-your-writes when replicas lag behind the primary?',
            'body' => 'After submitting a form, users are redirected to a page served by a read replica and '
                . 'sometimes do not see their change. Should I route recent writers to the primary, use '
                . 'session stickiness, or track replication positions?',
        ],
        [
            'title' => 'How should services authenticate each other with OAuth 2.0 and JWT?',
            'body' => 'A backend service needs to call another one on behalf of a user, and sometimes on its own '
                . 'behalf. When should it forward the access token of the user, and when should it use the '
                . 'client credentials grant with an identity of its own?',
        ],
        [
            'title' => 'Do I need a message queue or a log-based broker such as Kafka?',
            'body' => 'We want to decouple services and keep a history of events that new consumers can replay. '
                . 'What are the practical differences between a traditional queue and a distributed log '
                . 'regarding ordering, retention, and consumer scaling?',
        ],
        [
            'title' => 'Is an enterprise service bus still relevant for integrating legacy systems?',
            'body' => 'Our organization runs several legacy information systems that exchange files and SOAP '
                . 'messages. Would a central integration bus still be a reasonable choice today, or do '
                . 'lightweight message brokers and API gateways cover the same needs?',
        ],
    ];

    public function getDescription(): string
    {
        return 'Seed 10 users and 30 questions to try the application out (dev only)';
    }

    public function up(Schema $schema): void
    {
        if (!self::isDevelopment()) {
            // Not skipIf(): a skipped migration is not recorded, it would stay pending forever
            // and "doctrine:migrations:up-to-date" would fail.
            $this->write('The seed has public credentials: it is only loaded in "dev", nothing to do here.');

            return;
        }

        // The hasher "auto" of the application starts with this one, with the same default cost:
        // the hash is accepted at the sign in, and it does not need a rehash.
        $password = (new NativePasswordHasher())->hash(self::PASSWORD);

        $userIds = [];
        foreach (self::USERS as $name => $email) {
            $userIds[] = $userId = Uuid::uuid7()->toString();
            $this->addSql(
                'INSERT INTO users (id, name, email, password) VALUES (?, ?, ?, ?)',
                [$userId, $name, $email, $password],
            );
        }

        $now = new DateTimeImmutable();
        $total = count(self::QUESTIONS);
        foreach (self::QUESTIONS as $position => $question) {
            $hoursAgo = ($total - $position) * self::HOURS_BETWEEN_QUESTIONS;
            $this->addSql(
                'INSERT INTO questions (id, title, body, created_at, user_id) VALUES (?, ?, ?, ?, ?)',
                [
                    Uuid::uuid7()->toString(),
                    $question['title'],
                    $question['body'],
                    $now->modify(sprintf('-%d hours', $hoursAgo)),
                    $userIds[random_int(0, count($userIds) - 1)],
                ],
                [3 => Types::DATETIME_IMMUTABLE],
            );
        }
    }

    /**
     * Removes the seeded users and every question they posted, the ones posted after the seed included:
     * a question cannot outlive its author.
     */
    public function down(Schema $schema): void
    {
        if (!self::isDevelopment()) {
            $this->write('The seed is only loaded in "dev", there is nothing to remove.');

            return;
        }

        $emails = array_values(self::USERS);
        $this->addSql(
            'DELETE FROM questions WHERE user_id IN (SELECT id FROM users WHERE email IN (?))',
            [$emails],
            [ArrayParameterType::STRING],
        );
        $this->addSql('DELETE FROM users WHERE email IN (?)', [$emails], [ArrayParameterType::STRING]);
    }

    /**
     * An unknown environment is not the development one.
     */
    private static function isDevelopment(): bool
    {
        return ($_SERVER['APP_ENV'] ?? null) === 'dev';
    }
}
