<?php

declare(strict_types=1);

use Mint\Core\Database\MigrationInterface;

return new class implements MigrationInterface {
    /**
     * Get the migration name.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'make_usernames_unique';
    }

    /**
     * Run the migration. Fails if two users already share a name: rename one first.
     *
     * @param  PDO  $pdo
     *
     * @return void
     */
    public function up(PDO $pdo): void
    {
        $pdo->exec('CREATE UNIQUE INDEX users_username_unique ON users (username)');
    }

    /**
     * Reverse the migration.
     *
     * @param  PDO  $pdo
     *
     * @return void
     */
    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP INDEX users_username_unique');
    }
};
