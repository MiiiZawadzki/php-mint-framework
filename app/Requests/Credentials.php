<?php

declare(strict_types=1);

namespace App\Requests;

/**
 * Login and registration input, shared by the web forms and the API.
 */
readonly class Credentials
{
    public string $username;
    public string $password;
    private string $confirmation;

    /**
     * @param array<string, mixed> $input
     */
    public function __construct(array $input)
    {
        $this->username = trim($this->text($input, 'username'));
        $this->password = $this->text($input, 'password');
        $this->confirmation = $this->text($input, 'password_confirmation');
    }

    /**
     * Check the input of a login.
     *
     * @return string|null  Error message, or null if the input is fine
     */
    public function loginError(): ?string
    {
        if ($this->username === '' || $this->password === '') {
            return 'Username and password are required.';
        }

        return null;
    }

    /**
     * Check the input of a registration.
     *
     * @return string|null  Error message, or null if the input is fine
     */
    public function registrationError(): ?string
    {
        if ($this->loginError() !== null) {
            return $this->loginError();
        }

        // \p{C} = invisible and control characters. Broken UTF-8 never matches.
        if (preg_match('/^[^\p{C}]{1,50}$/Du', $this->username) !== 1) {
            return 'Username must be at most 50 characters, with no invisible characters.';
        }

        if (strlen($this->password) < 6) {
            return 'Password must be at least 6 characters.';
        }

        // bcrypt ignores everything after 72 bytes and doesn't accept null bytes
        if (strlen($this->password) > 72) {
            return 'Password must be at most 72 bytes.';
        }

        if (str_contains($this->password, "\0")) {
            return 'Password contains a character that is not allowed.';
        }

        if ($this->password !== $this->confirmation) {
            return 'Passwords do not match.';
        }

        return null;
    }

    /**
     * Get a text value. Anything else (a list, a number, nothing) counts as empty.
     *
     * @param array<string, mixed> $input
     * @param string $key
     *
     * @return string
     */
    private function text(array $input, string $key): string
    {
        $value = $input[$key] ?? null;

        return is_string($value) ? $value : '';
    }
}
