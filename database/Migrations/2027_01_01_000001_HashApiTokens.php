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
        return 'hash_api_tokens';
    }

    /**
     * Run the migration. Old plain text tokens are deleted: API users log in again.
     *
     * @param  PDO  $pdo
     *
     * @return void
     */
    public function up(PDO $pdo): void
    {
        $pdo->exec('UPDATE users SET api_token = NULL');
        $pdo->exec('ALTER TABLE users RENAME COLUMN api_token TO api_token_hash');
        $pdo->exec('ALTER TABLE users ADD COLUMN api_token_expires_at INTEGER DEFAULT NULL');
    }

    /**
     * Reverse the migration. Hashes can't be turned back into tokens, so they are deleted.
     *
     * @param  PDO  $pdo
     *
     * @return void
     */
    public function down(PDO $pdo): void
    {
        $pdo->exec('UPDATE users SET api_token_hash = NULL');
        $pdo->exec('ALTER TABLE users DROP COLUMN api_token_expires_at');
        $pdo->exec('ALTER TABLE users RENAME COLUMN api_token_hash TO api_token');
    }
};
