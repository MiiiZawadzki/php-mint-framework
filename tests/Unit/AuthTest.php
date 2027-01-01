<?php

declare(strict_types=1);

use App\Models\User;
use Mint\Core\Auth\Auth;
use Mint\Core\Http\Csrf;
use Mint\Core\Http\Request;
use Mint\Core\Http\SessionManager;

beforeEach(function () {
    $this->pdo = createTestDatabase();

    // Insert a test user
    $hash = password_hash('secret123', PASSWORD_DEFAULT);
    $this->pdo->prepare('INSERT INTO users (username, password) VALUES (?, ?)')->execute(['testuser', $hash]);
});

describe('Auth', function () {
    describe('session-based auth', function () {
        it('attempt succeeds with valid credentials', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->attempt('testuser', 'secret123'))->toBeTrue();
            expect($auth->check())->toBeTrue();
            expect($auth->user()->username)->toBe('testuser');
        });

        it('attempt fails with wrong password', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->attempt('testuser', 'wrongpassword'))->toBeFalse();
            expect($auth->check())->toBeFalse();
        });

        it('attempt fails with non-existent user', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->attempt('nobody', 'secret123'))->toBeFalse();
        });

        it('login stores user in session', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            $auth->attempt('testuser', 'secret123');

            expect($session->get('auth_user_id'))->toBe(1);
        });

        it('login gives the session a new id', function () {
            $session = createTestSession();
            $auth = createAuthWithDb($this->pdo, $session, createAuthMockRequest());

            $auth->attempt('testuser', 'secret123');

            expect($session->regenerated)->toBe(1);
        });

        it('login replaces the csrf token', function () {
            $session = createTestSession();
            $auth = createAuthWithDb($this->pdo, $session, createAuthMockRequest());
            $token = (new Csrf($session))->token();

            $auth->attempt('testuser', 'secret123');

            expect((new Csrf($session))->token())->not->toBe($token);
        });

        it('failed login keeps the session id', function () {
            $session = createTestSession();
            $auth = createAuthWithDb($this->pdo, $session, createAuthMockRequest());

            $auth->attempt('testuser', 'wrongpassword');

            expect($session->regenerated)->toBe(0);
        });

        it('logout removes all session data', function () {
            $session = createTestSession();
            $auth = createAuthWithDb($this->pdo, $session, createAuthMockRequest());

            $auth->attempt('testuser', 'secret123');
            $session->set('other', 'value');
            $auth->logout();

            expect($session->has('other'))->toBeFalse();
            expect($session->regenerated)->toBe(2);
        });

        it('logout clears user from session', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            $auth->attempt('testuser', 'secret123');
            expect($auth->check())->toBeTrue();

            $auth->logout();
            expect($auth->check())->toBeFalse();
            expect($session->has('auth_user_id'))->toBeFalse();
        });

        it('guest returns true when not authenticated', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->guest())->toBeTrue();
        });

        it('guest returns false when authenticated', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            $auth->attempt('testuser', 'secret123');

            expect($auth->guest())->toBeFalse();
        });

        it('id returns user id when authenticated', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            $auth->attempt('testuser', 'secret123');

            expect($auth->id())->toBe(1);
        });

        it('id returns null when not authenticated', function () {
            $session = createTestSession();
            $request = createAuthMockRequest();
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->id())->toBeNull();
        });
    });

    describe('token-based auth', function () {
        it('authenticates via bearer token in header', function () {
            $token = User::findById(1)->generateApiToken();

            $session = createTestSession();
            $request = createAuthMockRequest('GET', '/', ['Authorization' => "Bearer $token"]);
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->check())->toBeTrue();
            expect($auth->user()->username)->toBe('testuser');
        });

        it('rejects invalid bearer token', function () {
            $session = createTestSession();
            $request = createAuthMockRequest('GET', '/', ['Authorization' => 'Bearer invalidtoken']);
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->check())->toBeFalse();
        });

        it('uses the token and not the session when both are sent', function () {
            User::create('other', 'secret123');
            $session = createTestSession();
            $session->set('auth_user_id', 1);
            $token = User::findByUsername('other')->generateApiToken();

            $request = createAuthMockRequest('GET', '/', ['Authorization' => "Bearer $token"]);
            expect(createAuthWithDb($this->pdo, $session, $request)->user()->username)->toBe('other');

            $request = createAuthMockRequest('GET', '/', ['Authorization' => 'Bearer invalidtoken']);
            expect(createAuthWithDb($this->pdo, $session, $request)->check())->toBeFalse();
        });

        it('ignores non-bearer authorization header', function () {
            $session = createTestSession();
            $request = createAuthMockRequest('GET', '/', ['Authorization' => 'Basic dXNlcjpwYXNz']);
            $auth = createAuthWithDb($this->pdo, $session, $request);

            expect($auth->check())->toBeFalse();
        });
    });
});

// Helper functions for auth tests

function createAuthMockRequest(string $method = 'GET', string $uri = '/', array $headers = []): Request
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;

    // Clear old HTTP_ headers
    foreach (array_keys($_SERVER) as $key) {
        if (str_starts_with($key, 'HTTP_')) {
            unset($_SERVER[$key]);
        }
    }

    // Set headers
    foreach ($headers as $name => $value) {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $_SERVER[$key] = $value;
    }

    return new Request();
}

/**
 * Creates an Auth instance wired to the given test PDO.
 *
 * We override the Database connection so User model queries use our in-memory DB.
 */
function createAuthWithDb(PDO $pdo, SessionManager $session, Request $request): Auth
{
    useTestDatabase($pdo);

    return new Auth($session, $request);
}
