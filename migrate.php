<?php

declare(strict_types=1);

// Usage:
//   php migrate.php            run all new migrations
//   php migrate.php rollback   undo the last migration

require __DIR__ . '/bootstrap.php';

use Mint\Core\Database\Database;
use Mint\Core\Database\MigrationRepository;
use Mint\Core\Database\MigrationRunner;

$command = $argv[1] ?? 'run';

if (!in_array($command, ['run', 'rollback'], true)) {
    echo "Unknown command: {$command}. Use \"php migrate.php\" or \"php migrate.php rollback\".\n";
    exit(1);
}

$pdo = Database::getConnection();
$runner = new MigrationRunner($pdo, new MigrationRepository($pdo));
$migrations = MigrationRunner::load(__DIR__ . '/database/Migrations');

if ($command === 'rollback') {
    $runner->rollback($migrations);
} else {
    $runner->run($migrations);
}
