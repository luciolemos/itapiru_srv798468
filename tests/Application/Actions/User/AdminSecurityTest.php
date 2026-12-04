<?php

declare(strict_types=1);

namespace Tests\Application\Actions\User;

use App\Infrastructure\Persistence\Dashboard\DashboardRepository;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    private const DEFAULT_ADMIN_USER = 'admin';
    private const DEFAULT_ADMIN_PASSWORD = 'admin123';

    protected function setUp(): void
    {
        parent::setUp();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }

        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }

        $_SESSION = [];

        parent::tearDown();
    }

    public function testAdminLoginPostWithoutCsrfShowsSessionExpiredMessage(): void
    {
        $app = $this->getAppInstance();

        $request = $this->createRequest('POST', '/itapiru/login')->withParsedBody([
            'username' => $this->adminUsername(),
            'password' => $this->adminPassword(),
        ]);

        $response = $app->handle($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString(
            'Sessão expirada. Atualize a página e tente novamente.',
            (string) $response->getBody()
        );
        $this->assertEmpty($_SESSION['is_admin'] ?? null);
    }

    public function testAdminLoginLocksAfterTooManyInvalidAttempts(): void
    {
        $app = $this->getAppInstance();

        $csrf = $this->fetchCsrfToken($app);

        $response = null;
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $request = $this->createRequest('POST', '/itapiru/login')->withParsedBody([
                'csrf_token' => $csrf,
                'username' => $this->adminUsername(),
                'password' => 'senha-incorreta',
            ]);

            $response = $app->handle($request);
        }

        $this->assertNotNull($response);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString(
            'Muitas tentativas. Acesso bloqueado por 10 minutos.',
            (string) $response->getBody()
        );

        $attemptState = $_SESSION['admin_login_attempts'] ?? null;
        $this->assertIsArray($attemptState);
        $this->assertGreaterThan(time(), (int) ($attemptState['locked_until'] ?? 0));
    }

    public function testAdminLoginWhileLockedShowsRemainingSecondsMessage(): void
    {
        $app = $this->getAppInstance();

        $csrf = $this->fetchCsrfToken($app);
        $_SESSION['admin_login_attempts'] = [
            'count' => 0,
            'first' => time(),
            'locked_until' => time() + 120,
        ];

        $request = $this->createRequest('POST', '/itapiru/login')->withParsedBody([
            'csrf_token' => $csrf,
            'username' => $this->adminUsername(),
            'password' => $this->adminPassword(),
        ]);

        $response = $app->handle($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('Muitas tentativas. Tente novamente em', (string) $response->getBody());
        $this->assertEmpty($_SESSION['is_admin'] ?? null);
    }

    public function testAdminSectionCreateWithInvalidCsrfSetsFlashAndRedirects(): void
    {
        $app = $this->getAppInstance();

        $_SESSION['is_admin'] = true;
        $_SESSION['admin_user'] = $this->adminUsername();
        $_SESSION['csrf_token'] = 'token-valido';

        $request = $this->createRequest('POST', '/itapiru/admin/sections/create')->withParsedBody([
            'csrf_token' => 'token-invalido',
            'slug' => 'nova-secao',
            'label' => 'Nova Seção',
            'description' => 'Descrição',
            'order' => 1,
        ]);

        $response = $app->handle($request);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/itapiru/admin?entity=subgroups', $response->getHeaderLine('Location'));
        $this->assertEquals(
            'Falha de validação CSRF. Atualize a página e tente novamente.',
            $_SESSION['admin_flash'] ?? null
        );
    }

    public function testAdminLoginWithValidCsrfAndCredentialsRedirectsAndResetsAttempts(): void
    {
        $app = $this->getAppInstance();

        $csrf = $this->fetchCsrfToken($app);
        $_SESSION['admin_login_attempts'] = [
            'count' => 3,
            'first' => time() - 120,
            'locked_until' => 0,
        ];

        $request = $this->createRequest('POST', '/itapiru/login')->withParsedBody([
            'csrf_token' => $csrf,
            'username' => $this->adminUsername(),
            'password' => $this->adminPassword(),
        ]);

        $response = $app->handle($request);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/itapiru/admin', $response->getHeaderLine('Location'));
        $this->assertTrue((bool) ($_SESSION['is_admin'] ?? false));
        $this->assertEquals($this->adminUsername(), $_SESSION['admin_user'] ?? null);

        $attemptState = $_SESSION['admin_login_attempts'] ?? null;
        $this->assertIsArray($attemptState);
        $this->assertSame(0, (int) ($attemptState['count'] ?? -1));
        $this->assertSame(0, (int) ($attemptState['locked_until'] ?? -1));
    }

    public function testAdminLogoutWithInvalidCsrfKeepsSessionAndRedirectsToAdmin(): void
    {
        $app = $this->getAppInstance();

        $_SESSION['is_admin'] = true;
        $_SESSION['admin_user'] = $this->adminUsername();
        $_SESSION['csrf_token'] = 'token-valido';

        $request = $this->createRequest('POST', '/itapiru/logout')->withParsedBody([
            'csrf_token' => 'token-invalido',
        ]);

        $response = $app->handle($request);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/itapiru/admin', $response->getHeaderLine('Location'));
        $this->assertTrue((bool) ($_SESSION['is_admin'] ?? false));
        $this->assertEquals($this->adminUsername(), $_SESSION['admin_user'] ?? null);
    }

    public function testAdminLogoutWithValidCsrfClearsSessionAndRedirectsToLogin(): void
    {
        $app = $this->getAppInstance();

        $_SESSION['is_admin'] = true;
        $_SESSION['admin_user'] = $this->adminUsername();
        $_SESSION['csrf_token'] = 'token-valido';

        $request = $this->createRequest('POST', '/itapiru/logout')->withParsedBody([
            'csrf_token' => 'token-valido',
        ]);

        $response = $app->handle($request);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/itapiru/login', $response->getHeaderLine('Location'));
        $this->assertArrayNotHasKey('is_admin', $_SESSION);
        $this->assertArrayNotHasKey('admin_user', $_SESSION);
    }

    public function testAdminCanToggleGroupVisibilityWithValidCsrf(): void
    {
        $app = $this->getAppInstance();
        /** @var DashboardRepository $repo */
        $repo = $app->getContainer()->get(DashboardRepository::class);
        $group = $repo->getAllGroups()[0] ?? null;

        $this->assertIsArray($group);
        $slug = (string) $group['slug'];
        $repo->setGroupVisibility($slug, 'public');
        $_SESSION['is_admin'] = true;
        $_SESSION['admin_user'] = $this->adminUsername();
        $_SESSION['csrf_token'] = 'token-valido';

        try {
            $request = $this->createRequest('POST', '/itapiru/admin/groups/visibility')->withParsedBody([
                'csrf_token' => 'token-valido',
                'slug' => $slug,
            ]);
            $response = $app->handle($request);

            $this->assertEquals(302, $response->getStatusCode());
            $this->assertEquals('/itapiru/admin?entity=groups', $response->getHeaderLine('Location'));
            $this->assertSame('admin', $repo->getGroupsBySlug()[$slug]['visibility']);
        } finally {
            $repo->setGroupVisibility($slug, 'public');
        }
    }

    public function testAdminAccountListsAllSupportedDefaultAvatarFiles(): void
    {
        $app = $this->getAppInstance();

        $_SESSION['is_admin'] = true;
        $_SESSION['admin_user'] = $this->adminUsername();

        $response = $app->handle($this->createRequest('GET', '/itapiru/admin/account'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('value="face1_620_620.png"', (string) $response->getBody());
        self::assertStringContainsString('value="face21_620_620.png"', (string) $response->getBody());
    }

    public function testAdminAvatarEndpointReturnsTheSelectedImage(): void
    {
        $app = $this->getAppInstance();

        $_SESSION['admin_user'] = $this->adminUsername();

        $response = $app->handle($this->createRequest('GET', '/itapiru/admin/avatar'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('image/png', $response->getHeaderLine('Content-Type'));
        self::assertNotSame('', (string) $response->getBody());
    }

    private function fetchCsrfToken($app): string
    {
        $response = $app->handle($this->createRequest('GET', '/itapiru/login'));

        $this->assertEquals(200, $response->getStatusCode());

        $token = $_SESSION['csrf_token'] ?? null;
        $this->assertIsString($token);
        $this->assertNotSame('', $token);

        return $token;
    }

    private function adminUsername(): string
    {
        $value = trim((string) getenv('ITAPIRU_ADMIN_USER'));
        return $value !== '' ? $value : self::DEFAULT_ADMIN_USER;
    }

    private function adminPassword(): string
    {
        $value = (string) getenv('ITAPIRU_ADMIN_PASSWORD');
        return $value !== '' ? $value : self::DEFAULT_ADMIN_PASSWORD;
    }
}
