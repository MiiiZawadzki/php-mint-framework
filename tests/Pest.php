<?php

declare(strict_types=1);

use Mint\Core\Http\SessionManager;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

// No custom TestCase needed for Unit tests

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Shared helpers
|--------------------------------------------------------------------------
*/

/**
 * Creates a mock session that stores data in a plain array (no actual PHP session).
 */
function createTestSession(): SessionManager
{
    // Use a simple in-memory stub instead of real sessions
    return new class extends SessionManager {
        private array $data = [];

        public int $regenerated = 0;

        public function set(string $key, mixed $value): void
        {
            $this->data[$key] = $value;
        }

        public function get(string $key): mixed
        {
            return $this->data[$key] ?? null;
        }

        public function has(string $key): bool
        {
            return isset($this->data[$key]);
        }

        public function remove(string $key): void
        {
            unset($this->data[$key]);
        }

        public function regenerate(): void
        {
            $this->regenerated++;
        }

        public function destroy(): void
        {
            $this->data = [];
            $this->regenerate();
        }
    };
}
