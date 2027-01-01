<?php

declare(strict_types=1);

use Mint\Core\Http\Csrf;
use Mint\Core\Http\Middleware\CsrfMiddleware;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;

beforeEach(function () {
    $this->csrf = new Csrf(createTestSession());
    $this->server = $_SERVER;
    $this->post = $_POST;
});

afterEach(function () {
    $_SERVER = $this->server;
    $_POST = $this->post;
    http_response_code(200);
});

/**
 * Sends a request through the middleware and tells if it was let through.
 */
function passesCsrf(Csrf $csrf, string $method, array $post = [], ?string $header = null): bool
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_POST = $post;
    unset($_SERVER['HTTP_X_CSRF_TOKEN']);
    if ($header !== null) {
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $header;
    }

    $passed = false;
    ob_start();
    (new CsrfMiddleware($csrf, new Response()))->handle(new Request(), function () use (&$passed) {
        $passed = true;
    });
    ob_end_clean();

    return $passed;
}

describe('CSRF', function () {
    it('keeps the same token during a session', function () {
        expect($this->csrf->token())->toHaveLength(64)->toBe($this->csrf->token());
    });

    it('lets requests that only read pass without a token', function (string $method) {
        expect(passesCsrf($this->csrf, $method))->toBeTrue();
    })->with(['GET', 'HEAD', 'OPTIONS']);

    it('blocks requests that can change data without a token', function (string $method) {
        expect(passesCsrf($this->csrf, $method))->toBeFalse();
    })->with(['POST', 'PUT', 'PATCH', 'DELETE']);

    it('blocks every token when the session has none', function () {
        expect(passesCsrf($this->csrf, 'POST', ['_token' => '']))->toBeFalse();
    });

    it('accepts the right token in a form field', function () {
        expect(passesCsrf($this->csrf, 'POST', ['_token' => $this->csrf->token()]))->toBeTrue();
    });

    it('accepts the right token in a header', function () {
        expect(passesCsrf($this->csrf, 'DELETE', header: $this->csrf->token()))->toBeTrue();
    });

    it('blocks a wrong token', function (mixed $token) {
        $this->csrf->token();

        expect(passesCsrf($this->csrf, 'POST', ['_token' => $token]))->toBeFalse();
    })->with(['wrong', '', [['array']]]);
});
