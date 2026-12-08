<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminUserController;
use App\Model\User;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class AdminUserControllerTest extends TestCase
{
    public function testVisitorIsRedirectedToLogin(): void
    {
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/login');
        $users = $this->createMock(User::class);
        $session = $this->createSession();

        (new AdminUserController($app, $users, $session))->index();
    }

    public function testDemotedSessionIsRejectedUsingCurrentDatabaseRole(): void
    {
        $session = $this->createSession();
        $session->set('user_id', 7)->set('role', 'administrateur')->set('email', 'old@example.mg');

        $users = $this->getMockBuilder(User::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['find'])
            ->getMock();
        $users->method('find')->with(7)->willReturn(new Collection([
            'id' => 7,
            'email' => 'agent@example.mg',
            'role' => 'utilisateur',
        ]));

        $response = $this->createMock(Response::class);
        $response->expects($this->once())->method('status')->with(403);
        $app = $this->createApp($response);
        $app->expects($this->once())
            ->method('render')
            ->with('errors/403', ['message' => 'Réservé aux administrateurs.']);

        (new AdminUserController($app, $users, $session))->index();

        self::assertSame('utilisateur', $session->get('role'));
        self::assertSame('agent@example.mg', $session->get('email'));
    }

    public function testAdministratorCannotChangeOwnRole(): void
    {
        $session = $this->createSession();
        $session->set('user_id', 1)->set('role', 'administrateur');
        $users = $this->getMockBuilder(User::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['find', 'updateRole'])
            ->getMock();
        $users->method('find')->with(1)->willReturn(new Collection([
            'id' => 1,
            'email' => 'admin@example.mg',
            'role' => 'administrateur',
        ]));
        $users->expects($this->never())->method('updateRole');

        $response = $this->createMock(Response::class);
        $response->expects($this->once())->method('status')->with(403);
        $app = $this->createApp($response);
        $app->expects($this->once())
            ->method('render')
            ->with('errors/403', ['message' => 'Vous ne pouvez pas modifier votre propre rôle.']);

        (new AdminUserController($app, $users, $session))->updateRole('1');
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'start_session' => false]);
    }

    /** @return Engine&MockObject */
    private function createApp(?Response $response = null): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render', 'redirect', 'response'])
            ->getMock();
        $app->method('response')->willReturn($response ?? $this->createMock(Response::class));
        return $app;
    }
}