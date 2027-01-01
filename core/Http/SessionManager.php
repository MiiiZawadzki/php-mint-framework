<?php

declare(strict_types=1);

namespace Mint\Core\Http;

class SessionManager
{
    /**
     * Start the session if not already started.
     */
    public function __construct()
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
     * Give the session a new ID and keep its data. The old ID stops working.
     *
     * @return void
     */
    public function regenerate(): void
    {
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
        unset($_SESSION[$key]);
    }

    /**
     * Delete all session data and continue with a new, empty session.
     *
     * @return void
     */
    public function destroy(): void
    {
        $_SESSION = [];
        $this->regenerate();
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
