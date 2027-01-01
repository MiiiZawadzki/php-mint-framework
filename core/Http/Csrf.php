<?php

declare(strict_types=1);

namespace Mint\Core\Http;

use Random\RandomException;

/**
 * Secret token that proves a form was sent from our own page.
 */
readonly class Csrf
{
    public const SESSION_KEY = 'csrf_token';

    public function __construct(
        private SessionManager $session,
    )
    {
    }

    /**
     * Get the token of the current session. Creates one on first use.
     *
     * @return string
     * @throws RandomException
     */
    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if ($token === null) {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Check if the request carries the right token, in a form field or a header.
     *
     * @param Request $request
     *
     * @return bool
     */
    public function isValid(Request $request): bool
    {
        $expected = $this->session->get(self::SESSION_KEY);
        $token = $request->getInput()['_token'] ?? $request->getHeader('X-CSRF-Token');

        return is_string($expected) && is_string($token) && hash_equals($expected, $token);
    }
}
