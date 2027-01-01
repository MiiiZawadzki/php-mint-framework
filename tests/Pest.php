<?php

declare(strict_types=1);

use Mint\Core\Database\Database;
use Mint\Core\Database\MigrationRepository;
use Mint\Core\Database\MigrationRunner;
use Mint\Core\Http\SessionManager;

require_once __DIR__ . '/Support/TestServer.php';
require_once __DIR__ . '/Support/TestBrowser.php';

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

/**
 * Creates an in-memory database with the real migrations and makes the app use it.
 */
function createTestDatabase(): PDO
{
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    ob_start();
    (new MigrationRunner($pdo, new MigrationRepository($pdo)))->run(
        MigrationRunner::load(dirname(__DIR__) . '/database/Migrations')
    );
    ob_end_clean();

    useTestDatabase($pdo);

    return $pdo;
}

/**
 * Makes the app use the given database connection.
 */
function useTestDatabase(PDO $pdo): void
{
    (new ReflectionClass(Database::class))->setStaticPropertyValue('connection', $pdo);
}
