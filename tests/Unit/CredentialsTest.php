<?php

declare(strict_types=1);

use App\Requests\Credentials;

/**
 * Checks a registration where only the given fields differ from correct input.
 */
function registrationError(array $changes = []): ?string
{
    return (new Credentials([
        'username' => 'anna',
        'password' => 'secret1',
        'password_confirmation' => 'secret1',
        ...$changes,
    ]))->registrationError();
}

describe('Credentials', function () {
    it('accepts correct input', function () {
        expect(registrationError())->toBeNull();
        expect(registrationError(['username' => 'Zażółć 😀']))->toBeNull();
        expect(registrationError(['username' => str_repeat('ż', 50)]))->toBeNull();
    });

    it('removes spaces around the username but not the password', function () {
        $credentials = new Credentials(['username' => ' anna ', 'password' => ' secret1 ']);

        expect($credentials->username)->toBe('anna');
        expect($credentials->password)->toBe(' secret1 ');
    });

    it('treats values that are not text as empty', function (mixed $value) {
        $credentials = new Credentials(['username' => $value, 'password' => $value]);

        expect($credentials->loginError())->toBe('Username and password are required.');
        expect($credentials->registrationError())->toBe('Username and password are required.');
    })->with([[['a']], 123, true, null]);

    it('rejects a bad username', function (string $username) {
        expect(registrationError(['username' => $username]))->toStartWith('Username must be');
    })->with([
        'too long' => str_repeat('a', 51),
        'broken UTF-8' => "anna\xff",
        'line break' => "an\nna",
    ]);

    it('rejects a bad password', function (string $password, string $error) {
        expect(registrationError(['password' => $password, 'password_confirmation' => $password]))->toBe($error);
    })->with([
        'too short' => ['12345', 'Password must be at least 6 characters.'],
        'too long' => [str_repeat('a', 73), 'Password must be at most 72 bytes.'],
        'null byte' => ["secret\0one", 'Password contains a character that is not allowed.'],
    ]);

    it('rejects passwords that do not match', function () {
        expect(registrationError(['password_confirmation' => 'other1']))->toBe('Passwords do not match.');
        expect(registrationError(['password_confirmation' => ['secret1']]))->toBe('Passwords do not match.');
    });
});
