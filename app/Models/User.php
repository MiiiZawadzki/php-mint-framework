<?php

declare(strict_types=1);

namespace App\Models;

use Mint\Core\Database\Database;
use PDO;
use PDOException;
use Random\RandomException;

readonly class User
{
    /**
     * How long an API token works, in seconds (30 days).
     */
    public const TOKEN_LIFETIME = 30 * 24 * 60 * 60;

    /**
     * @param  int  $id
     * @param  string  $username
     * @param  string  $password
     */
    public function __construct(
        public int $id,
        public string $username,
        private string $password,
    ) {
    }

    /**
     * Create a new user.
     *
     * @param  string  $username
     * @param  string  $password
     *
     * @return static|null  Null if the username is already taken
     */
    public static function create(string $username, string $password): ?static
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('INSERT INTO users (username, password) VALUES (:username, :password)');

        try {
            $stmt->execute([
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            // 23000 = a database rule was broken, here: usernames are unique
            if ($exception->getCode() === '23000') {
                return null;
            }

            throw $exception;
        }

        $id = (int)$pdo->lastInsertId();

        return new static($id, $username, '');
    }

    /**
     * Find a user by ID.
     *
     * @param  int  $id
     *
     * @return static|null
     */
    public static function findById(int $id): ?static
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return static::fromRow($row);
    }

    /**
     * Find a user by username.
     *
     * @param  string  $username
     *
     * @return static|null
     */
    public static function findByUsername(string $username): ?static
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return static::fromRow($row);
    }

    /**
     * Find a user by API token. Expired tokens don't count.
     *
     * @param  string  $token
     *
     * @return static|null
     */
    public static function findByToken(string $token): ?static
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'SELECT * FROM users WHERE api_token_hash = :hash AND api_token_expires_at > :now LIMIT 1'
        );
        $stmt->execute(['hash' => self::hashToken($token), 'now' => time()]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return static::fromRow($row);
    }

    /**
     * Verify a password against the stored hash.
     *
     * @param  string  $password
     *
     * @return bool
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }

    /**
     * Generate an API token for this user. It replaces the previous one.
     *
     * @return string
     * @throws RandomException
     */
    public function generateApiToken(): string
    {
        $token = bin2hex(random_bytes(32));

        $this->storeToken(self::hashToken($token), time() + self::TOKEN_LIFETIME);

        return $token;
    }

    /**
     * Cancel the API token of this user.
     *
     * @return void
     */
    public function revokeApiToken(): void
    {
        $this->storeToken(null, null);
    }

    /**
     * @param  string|null  $hash
     * @param  int|null  $expiresAt
     *
     * @return void
     */
    private function storeToken(?string $hash, ?int $expiresAt): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET api_token_hash = :hash, api_token_expires_at = :expires_at WHERE id = :id'
        );
        $stmt->execute(['hash' => $hash, 'expires_at' => $expiresAt, 'id' => $this->id]);
    }

    /**
     * Only this hash is stored, so a stolen database doesn't contain working tokens.
     *
     * @param  string  $token
     *
     * @return string
     */
    private static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Create a User instance from a database row.
     *
     * @param  array<string, mixed>  $row
     *
     * @return static
     */
    private static function fromRow(array $row): static
    {
        return new static(
            id: (int)$row['id'],
            username: $row['username'],
            password: $row['password'],
        );
    }
}
