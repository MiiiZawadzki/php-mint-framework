<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Requests\Credentials;
use Mint\Core\Auth\Auth;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;
use Random\RandomException;

class ApiAuthController
{
    public function __construct(
        private readonly Auth $auth,
    ) {
    }

    /**
     * Handle an API login request. Returns a bearer token.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     * @throws RandomException
     */
    public function login(Request $request, Response $response): void
    {
        $credentials = new Credentials($request->getJson());

        $error = $credentials->loginError();
        if ($error !== null) {
            $response->send(['error' => $error], 422);
            return;
        }

        $user = User::findByUsername($credentials->username);

        if (!$user || !$user->verifyPassword($credentials->password)) {
            $response->send(['error' => 'Invalid credentials.'], 401);
            return;
        }

        $token = $user->generateApiToken();

        $response->send($this->userTokenPayload($user, $token));
    }

    /**
     * Handle an API registration request. Returns a bearer token.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     * @throws RandomException
     */
    public function register(Request $request, Response $response): void
    {
        $credentials = new Credentials($request->getJson());

        $error = $credentials->registrationError();
        if ($error !== null) {
            $response->send(['error' => $error], 422);
            return;
        }

        $user = User::create($credentials->username, $credentials->password);
        if ($user === null) {
            $response->send(['error' => 'Username already taken.'], 409);
            return;
        }

        $token = $user->generateApiToken();

        $response->send($this->userTokenPayload($user, $token), 201);
    }

    /**
     * @param  User  $user
     * @param  string  $token
     * @return array
     */
    private function userTokenPayload(User $user, string $token): array
    {
        return [
            'data' => [
                'user' => ['id' => $user->id, 'username' => $user->username],
                'token' => $token,
                'expires_in' => User::TOKEN_LIFETIME,
            ],
        ];
    }

    /**
     * Handle an API logout request. The token stops working.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     */
    public function logout(Request $request, Response $response): void
    {
        $this->auth->user()->revokeApiToken();

        $response->send(['data' => ['message' => 'Logged out.']]);
    }

    /**
     * Get the currently authenticated user.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     */
    public function user(Request $request, Response $response): void
    {
        $user = $this->auth->user();

        $response->send([
            'data' => [
                'id' => $user->id,
                'username' => $user->username,
            ],
        ]);
    }
}
