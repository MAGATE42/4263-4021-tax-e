<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\SecurityHeadersMiddleware;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class SecurityHeadersMiddlewareTest extends TestCase
{
    public function testBeforeSetsSecurityHeaders(): void
    {
        $headers = [];

        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();

        $response->method('header')
            ->willReturnCallback(static function ($name, $value = null) use (&$headers, $response) {
                if ($value !== null) {
                    $headers[$name] = $value;
                }
                return $response;
            });

        $request = $this->createMock(Request::class);
        $request->method = 'GET';
        $request->data = new Collection([]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['response', 'request', 'halt'])
            ->getMock();

        $app->method('get')->with('csp_nonce')->willReturn('abc123nonce');
        $app->method('response')->willReturn($response);
        $app->method('request')->willReturn($request);

        $session = new Session(['test_mode' => true, 'start_session' => false]);
        $middleware = new SecurityHeadersMiddleware($app, $session);
        $middleware->before([]);

        $this->assertArrayHasKey('Content-Security-Policy', $headers);
        $this->assertStringContainsString('nonce-abc123nonce', $headers['Content-Security-Policy']);
        $this->assertSame('SAMEORIGIN', $headers['X-Frame-Options']);
        $this->assertSame('nosniff', $headers['X-Content-Type-Options']);
        $this->assertArrayHasKey('Strict-Transport-Security', $headers);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $session->get('csrf_token'));
    }

    public function testBeforeRejectsPostWithoutMatchingCsrfToken(): void
    {
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->method('header')->willReturnSelf();

        $request = $this->createMock(Request::class);
        $request->method = 'POST';
        $request->data = new Collection(['csrf_token' => 'wrong']);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['response', 'request', 'halt'])
            ->getMock();
        $app->method('get')->willReturn('nonce');
        $app->method('response')->willReturn($response);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton de sécurité invalide.');

        $session = new Session(['test_mode' => true, 'start_session' => false]);
        $session->set('csrf_token', 'expected');
        $middleware = new SecurityHeadersMiddleware($app, $session);
        $middleware->before([]);
    }
}
