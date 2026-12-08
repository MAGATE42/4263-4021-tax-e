<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Reservation;
use App\Model\Client;
use App\Model\User;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class ReservationModelTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo|null */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/taxe_reservation_' . uniqid('', true) . '.sqlite';
        $db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath],
        ]));
        $this->db = $db;
        $schema = file_get_contents(__DIR__ . '/../../bd/schema.sql');
        $seed = file_get_contents(__DIR__ . '/../../bd/seed.sql');
        self::assertNotFalse($schema);
        self::assertNotFalse($seed);
        $db->exec($schema);
        $db->exec($seed);
    }

    protected function tearDown(): void
    {
        $this->db = null;
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testCreatedReservationStoresItsOwnerAndCancellationKeepsTheRecord(): void
    {
        $db = $this->database();
        $reservations = new Reservation($db);
        $id = $reservations->create([
            'client_id' => '1',
            'ligne_id' => '1',
            'places' => '1',
            'statut' => 'en_attente',
        ], 1);

        $created = $reservations->find($id);
        self::assertNotNull($created);
        self::assertSame(1, (int) $created['created_by']);

        $reservations->cancel($id);

        $cancelled = $reservations->find($id);
        self::assertNotNull($cancelled);
        self::assertSame('annulee', $cancelled['statut']);
        self::assertSame(1, (int) $cancelled['created_by']);
    }

    public function testDatabaseFactoryEnablesForeignKeysForNewSqliteConnections(): void
    {
        $connection = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath],
        ]));
        $statement = $connection->query('PRAGMA foreign_keys');

        self::assertNotFalse($statement);
        self::assertSame(1, (int) $statement->fetchColumn());
    }

    public function testClientCanBeDeletedWhenItsOnlyReservationsAreCancelled(): void
    {
        $db = $this->database();
        $clients = new Client($db);
        self::assertTrue($clients->hasReservations(1));

        $db->runQuery("UPDATE reservation SET statut = 'annulee' WHERE client_id = ?", [1]);

        self::assertFalse($clients->hasReservations(1));
        $clients->delete(1);

        self::assertNull($clients->find(1));
        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM reservation WHERE client_id = ?', [1]));
    }

    public function testUserRoleIsForcedAndTrashLifecycleWorks(): void
    {
        $users = new User($this->database());
        $id = $users->create('agent@example.mg', password_hash('password123', PASSWORD_DEFAULT));

        $user = $users->find($id);
        self::assertNotNull($user);
        self::assertSame('utilisateur', $user['role']);
        $users->moveToTrash($id);
        self::assertNull($users->findByEmail('agent@example.mg'));
        self::assertCount(1, $users->trash());

        $users->restore($id);
        self::assertNotNull($users->findByEmail('agent@example.mg'));
        $users->moveToTrash($id);
        $users->forceDelete($id);
        self::assertCount(0, $users->trash());
    }

    public function testDeletingTrashedUserPreservesReservationsWithoutOwner(): void
    {
        $db = $this->database();
        $db->runQuery(
            "INSERT INTO user (email, password_hash, role) VALUES (?, ?, 'administrateur')",
            ['second-admin@example.mg', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $userId = (int) $db->lastInsertId();
        $reservations = new Reservation($db);
        $id = $reservations->create([
            'client_id' => '1',
            'ligne_id' => '1',
            'places' => '1',
            'statut' => 'en_attente',
        ], $userId);

        $users = new User($db);
        $users->moveToTrash($userId);
        $users->forceDelete($userId);

        $reservation = $reservations->find($id);
        self::assertNotNull($reservation);
        self::assertNull($reservation['created_by']);
    }

    private function database(): SimplePdo
    {
        if (!$this->db instanceof SimplePdo) {
            throw new \RuntimeException('SQLite test connection is not initialized.');
        }
        return $this->db;
    }
}