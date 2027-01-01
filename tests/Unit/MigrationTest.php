<?php

declare(strict_types=1);

use Mint\Core\Database\MigrationInterface;
use Mint\Core\Database\MigrationRepository;
use Mint\Core\Database\MigrationRunner;

beforeEach(function () {
    $this->pdo = new PDO('sqlite::memory:');
    $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $this->repository = new MigrationRepository($this->pdo);
    $this->runner = new MigrationRunner($this->pdo, $this->repository);
    $this->migrations = MigrationRunner::load(dirname(__DIR__, 2) . '/database/Migrations');

    $this->tables = fn(): array => $this->pdo
        ->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
        ->fetchAll(PDO::FETCH_COLUMN);

    ob_start();
});

afterEach(function () {
    ob_end_clean();
});

/**
 * Creates a migration that makes one table and then fails.
 */
function createFailingMigration(): MigrationInterface
{
    return new class implements MigrationInterface {
        public function getName(): string
        {
            return 'failing';
        }

        public function up(PDO $pdo): void
        {
            $pdo->exec('CREATE TABLE half_done (id INTEGER)');
            throw new RuntimeException('failed');
        }

        public function down(PDO $pdo): void
        {
        }
    };
}

describe('Migrations', function () {
    it('runs every migration once', function () {
        $this->runner->run($this->migrations);
        $this->runner->run($this->migrations);

        expect($this->repository->getExecuted())
            ->toBe(array_map(fn(MigrationInterface $migration) => $migration->getName(), $this->migrations));
        expect(ob_get_contents())->toEndWith("Nothing to migrate.\n");
    });

    it('leaves nothing behind when a migration fails', function () {
        expect(fn() => $this->runner->run([createFailingMigration()]))->toThrow(RuntimeException::class, 'failed');

        expect(($this->tables)())->toBe(['migrations']);
        expect($this->repository->getExecuted())->toBe([]);
    });

    it('rolls back one migration at a time, down to an empty database', function () {
        $this->runner->run($this->migrations);

        for ($left = count($this->migrations) - 1; $left >= 0; $left--) {
            $this->runner->rollback($this->migrations);
            expect($this->repository->getExecuted())->toHaveCount($left);
        }

        expect(($this->tables)())->toBe(['migrations']);

        $this->runner->rollback($this->migrations);
        expect(ob_get_contents())->toEndWith("Nothing to roll back.\n");

        // And everything can run again
        $this->runner->run($this->migrations);
        expect(($this->tables)())->toBe(['migrations', 'users']);
    });
});
