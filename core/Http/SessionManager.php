<?php

declare(strict_types=1);

namespace Mint\Core\Http;

class SessionManager
{
    /**
     * Give the session a new ID and keep its data. The old ID stops working.
     *
     * @return void
     */
    public function regenerate(): void
    {
        $this->start();
        session_regenerate_id(true);
    }

    /**
     * Set a session value.
     *
     * @param string $key
     * @param mixed  $value
     *
     * @return void
     */
    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    /**
     * Get a session value.
     *
     * @param string $key
     *
     * @return mixed
     */
    public function get(string $key): mixed
    {
        $this->resume();

        return $_SESSION[$key] ?? null;
    }

    /**
     * Check if a session key exists.
     *
     * @param string $key
     *
     * @return bool
     */
    public function has(string $key): bool
    {
        $this->resume();

        return isset($_SESSION[$key]);
    }

    /**
     * Remove a session value.
     *
     * @param string $key
     *
     * @return void
     */
    public function remove(string $key): void
    {
        $this->resume();
        unset($_SESSION[$key]);
    }

    /**
     * Delete all session data and continue with a new, empty session.
     *
     * @return void
     */
    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];
        $this->regenerate();
    }

    /**
     * Start the session if not already started.
     *
     * @return void
     */
    private function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                // Ignore session IDs that the server did not create itself
                'use_strict_mode' => true,
                // Hide the cookie from JavaScript
                'cookie_httponly' => true,
                // Don't send the cookie with forms posted from other sites
                'cookie_samesite' => 'Lax',
                // On HTTPS, never send the cookie over plain HTTP
                'cookie_secure' => $this->isHttps(),
            ]);
        }
    }

    /**
     * Load the session only if the visitor already has one.
     *
     * Reading must not create a session: a form sent from another site comes
     * without the cookie, and a new cookie would log the visitor out.
     *
     * @return void
     */
    private function resume(): void
    {
        if (isset($_COOKIE[session_name()])) {
            $this->start();
        }
    }

    /**
     * Check if the visitor uses HTTPS, directly or through a proxy.
     *
     * @return bool
     */
    private function isHttps(): bool
    {
        $https = strtolower($_SERVER['HTTPS'] ?? '');

        return ($https !== '' && $https !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}
