<?php

declare(strict_types=1);

use App\Models\User;
use Mint\Core\Auth\Auth;
use Mint\Core\Http\Middleware\ApiAuthMiddleware;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;

beforeEach(function () {
    $this->pdo = createTestDatabase();
    $this->user = User::create('anna', 'secret1');
});

describe('User', function () {
    it('does not create two users with the same name', function () {
        expect(User::create('anna', 'other12'))->toBeNull();
        expect((int)$this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn())->toBe(1);
    });

    it('stores only the hash of an API token', function () {
        $token = $this->user->generateApiToken();
        $row = $this->pdo->query('SELECT * FROM users')->fetch(PDO::FETCH_ASSOC);

        expect($row)->not->toContain($token);
        expect(User::findByToken($token)->username)->toBe('anna');
        expect(User::findByToken($row['api_token_hash']))->toBeNull();
    });

    it('rejects an expired API token', function () {
        $token = $this->user->generateApiToken();
        $expiresAt = (int)$this->pdo->query('SELECT api_token_expires_at FROM users')->fetchColumn();
        expect($expiresAt - time())->toBeGreaterThan(User::TOKEN_LIFETIME - 5)->toBeLessThanOrEqual(User::TOKEN_LIFETIME);

        $this->pdo->exec('UPDATE users SET api_token_expires_at = ' . time());

        expect(User::findByToken($token))->toBeNull();
    });

    it('rejects an API token after logout or a newer login', function () {
        $first = $this->user->generateApiToken();
        $second = $this->user->generateApiToken();
        expect(User::findByToken($first))->toBeNull();

        $this->user->revokeApiToken();
        expect(User::findByToken($second))->toBeNull();
    });
});

describe('ApiAuthMiddleware', function () {
    it('does not accept a login session without a token', function () {
        $session = createTestSession();
        $session->set('auth_user_id', $this->user->id);
        unset($_SERVER['HTTP_AUTHORIZATION']);

        $request = new Request();
        $passed = false;

        ob_start();
        (new ApiAuthMiddleware(new Auth($session, $request), new Response()))
            ->handle($request, function () use (&$passed) {
                $passed = true;
            });
        $output = ob_get_clean();
        http_response_code(200);

        expect($passed)->toBeFalse();
        expect($output)->toBe('{"error":"Unauthenticated."}');
    });
});
