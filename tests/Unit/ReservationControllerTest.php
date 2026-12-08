<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ReservationController;
use App\Model\Client;
use App\Model\Ligne;
use App\Model\Reservation;
use App\Model\User;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use flight\net\Response;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class ReservationControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo|null */
    private $db;

    /** @var int */
    private $agentId;

    /** @var int */
    private $reservationId;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/taxe_reservation_controller_' . uniqid('', true) . '.sqlite';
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

        $users = new User($db);
        $this->agentId = $users->create('agent@example.mg', password_hash('password123', PASSWORD_DEFAULT));
        $this->reservationId = (new Reservation($db))->create([
            'client_id' => '1',
            'ligne_id' => '1',
            'places' => '1',
            'statut' => 'en_attente',
        ], 1);
    }

    protected function tearDown(): void
    {
        $this->db = null;
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testAgentCannotEditAnotherAgentsReservation(): void
    {
        $session = $this->sessionFor($this->agentId, 'utilisateur');
        $response = $this->createMock(Response::class);
        $response->expects($this->once())->method('status')->with(403);
        $app = $this->createApp($response);
        $app->expects($this->once())->method('render')->with(
            'errors/403',
            ['message' => 'Vous ne pouvez modifier que vos réservations.']
        );

        $this->controller($app, $session)->edit((string) $this->reservationId);
    }

    public function testAgentCannotCancelAReservation(): void
    {
        $session = $this->sessionFor($this->agentId, 'utilisateur');
        $response = $this->createMock(Response::class);
        $response->expects($this->once())->method('status')->with(403);
        $app = $this->createApp($response);
        $app->expects($this->once())->method('render')->with(
            'errors/403',
            ['message' => 'Seul un gestionnaire peut annuler une réservation.']
        );

        $this->controller($app, $session)->delete((string) $this->reservationId);

        $reservation = $this->reservations()->find($this->reservationId);
        self::assertNotNull($reservation);
        self::assertSame('en_attente', $reservation['statut']);
    }

    public function testManagerCanCancelAnotherAgentsReservation(): void
    {
        $db = $this->database();
        $db->runQuery(
            "INSERT INTO user (email, password_hash, role) VALUES (?, ?, 'gestionnaire')",
            ['manager@example.mg', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $managerId = (int) $db->lastInsertId();
        $session = $this->sessionFor($managerId, 'gestionnaire');
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/reservations');

        $this->controller($app, $session)->delete((string) $this->reservationId);

        $reservation = $this->reservations()->find($this->reservationId);
        self::assertNotNull($reservation);
        self::assertSame('annulee', $reservation['statut']);
    }

    public function testManagerCanUpdateReservationUsingStringRouteId(): void
    {
        $db = $this->database();
        $db->runQuery(
            "INSERT INTO user (email, password_hash, role) VALUES (?, ?, 'gestionnaire')",
            ['manager-update@example.mg', password_hash('password123', PASSWORD_DEFAULT)]
        );
        $managerId = (int) $db->lastInsertId();
        $session = $this->sessionFor($managerId, 'gestionnaire');

        $request = new \flight\net\Request([
            'method' => 'POST',
            'url' => '/reservations/' . $this->reservationId,
            'base' => '/',
            'query' => new \flight\util\Collection([]),
            'data' => new \flight\util\Collection([
                'client_id' => '1',
                'ligne_id' => '1',
                'places' => '4',
                'statut' => 'confirmee',
            ]),
            'cookies' => new \flight\util\Collection([]),
            'files' => new \flight\util\Collection([]),
            'type' => 'application/x-www-form-urlencoded',
        ]);
        $app = $this->createApp();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/reservations');

        $this->controller($app, $session)->update((string) $this->reservationId);

        $reservation = $this->reservations()->find($this->reservationId);
        self::assertNotNull($reservation);
        self::assertSame(4, (int) $reservation['places']);
        self::assertSame('confirmee', $reservation['statut']);
    }

    private function controller(Engine $app, Session $session): ReservationController
    {
        $db = $this->database();
        return new ReservationController(
            $app,
            new Reservation($db),
            new Client($db),
            new Ligne($db),
            new User($db),
            $session
        );
    }

    private function reservations(): Reservation
    {
        return new Reservation($this->database());
    }

    private function database(): SimplePdo
    {
        if (!$this->db instanceof SimplePdo) {
            throw new \RuntimeException('SQLite test connection is not initialized.');
        }
        return $this->db;
    }

    private function sessionFor(int $userId, string $role): Session
    {
        $session = new Session(['test_mode' => true, 'start_session' => false]);
        $session->set('user_id', $userId)->set('role', $role);
        return $session;
    }

    /** @return Engine&MockObject */
    private function createApp(?Response $response = null): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render', 'redirect', 'response', 'request'])
            ->getMock();
        $app->method('response')->willReturn($response ?? $this->createMock(Response::class));
        return $app;
    }
}