<?php

declare(strict_types=1);

namespace Mint\Core\Database;

use PDO;

class Database
{
    /**
     * Shared PDO connection instance.
     *
     * @var PDO|null
     */
    private static ?PDO $connection = null;

    /**
     * Get the database connection. The DB_PATH environment variable changes the
     * SQLite file, for example: DB_PATH=/var/data/app.sqlite
     *
     * @return PDO
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $path = getenv('DB_PATH') ?: __DIR__ . '/../../database/database.sqlite';

            self::$connection = new PDO('sqlite:' . $path);
            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        return self::$connection;
    }
}
