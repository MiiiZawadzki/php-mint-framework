<?php

declare(strict_types=1);

namespace Mint\Core\Database;

use PDO;
use RuntimeException;
use Throwable;

class MigrationRunner
{
    /**
     * @param  PDO  $pdo
     * @param  MigrationRepository  $repository
     */
    public function __construct(
        private PDO $pdo,
        private MigrationRepository $repository
    ) {
    }

    /**
     * Load all migration files from a directory, oldest first.
     *
     * @param  string  $directory
     *
     * @return array<int, MigrationInterface>
     */
    public static function load(string $directory): array
    {
        // glob() sorts by name, and the names start with a date
        return array_map(fn(string $file): MigrationInterface => require $file, glob($directory . '/*.php'));
    }

    /**
     * Run all pending migrations.
     *
     * @param  array<int, MigrationInterface>  $migrations
     *
     * @return void
     * @throws Throwable
     */
    public function run(array $migrations): void
    {
        $executed = $this->repository->getExecuted();
        $pending = array_filter(
            $migrations,
            fn(MigrationInterface $migration): bool => !in_array($migration->getName(), $executed, true),
        );

        if ($pending === []) {
            echo "Nothing to migrate.\n";
            return;
        }

        foreach ($pending as $migration) {
            echo "Running migration: {$migration->getName()}\n";

            $this->inTransaction(function () use ($migration): void {
                $migration->up($this->pdo);
                $this->repository->markAsExecuted($migration->getName());
            });
        }
    }

    /**
     * Undo the last executed migration.
     *
     * @param  array<int, MigrationInterface>  $migrations
     *
     * @return void
     * @throws Throwable
     */
    public function rollback(array $migrations): void
    {
        $executed = $this->repository->getExecuted();

        if ($executed === []) {
            echo "Nothing to roll back.\n";
            return;
        }

        $last = end($executed);

        foreach ($migrations as $migration) {
            if ($migration->getName() === $last) {
                echo "Rolling back migration: {$last}\n";

                $this->inTransaction(function () use ($migration): void {
                    $migration->down($this->pdo);
                    $this->repository->markAsRolledBack($migration->getName());
                });

                return;
            }
        }

        throw new RuntimeException("Migration file for [{$last}] not found.");
    }

    /**
     * Do everything or nothing: if a step fails, the database stays as it was.
     *
     * @param  callable  $steps
     *
     * @return void
     * @throws Throwable
     */
    private function inTransaction(callable $steps): void
    {
        $this->pdo->beginTransaction();

        try {
            $steps();
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }
}
