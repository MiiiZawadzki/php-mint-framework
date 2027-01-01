<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Requests\Credentials;
use Mint\Core\Auth\Auth;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;

class AuthController
{
    public function __construct(
        private readonly Auth $auth,
    ) {
    }

    /**
     * Show the login form.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     */
    public function showLoginForm(Request $request, Response $response): void
    {
        $this->renderLogin($response);
    }

    /**
     * Handle a login request.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     */
    public function login(Request $request, Response $response): void
    {
        $credentials = new Credentials($request->getInput());

        $error = $credentials->loginError();
        if ($error !== null) {
            $this->renderLogin($response, $error);
            return;
        }

        if (!$this->auth->attempt($credentials->username, $credentials->password)) {
            $this->renderLogin($response, 'Invalid username or password.');
            return;
        }

        $response->redirect('/dashboard');
    }

    /**
     * Show the registration form.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     */
    public function showRegisterForm(Request $request, Response $response): void
    {
        $this->renderRegister($response);
    }

    /**
     * Handle a registration request.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     */
    public function register(Request $request, Response $response): void
    {
        $credentials = new Credentials($request->getInput());

        $error = $credentials->registrationError();
        if ($error !== null) {
            $this->renderRegister($response, $error);
            return;
        }

        if (User::findByUsername($credentials->username) !== null) {
            $this->renderRegister($response, 'Username already taken.');
            return;
        }

        $user = User::create($credentials->username, $credentials->password);
        $this->auth->login($user);

        $response->redirect('/dashboard');
    }

    /**
     * Handle a logout request.
     *
     * @param  Request  $request
     * @param  Response  $response
     * @return void
     */
    public function logout(Request $request, Response $response): void
    {
        $this->auth->logout();
        $response->redirect('/login');
    }

    /**
     * @param  Response  $response
     * @param  string|null  $error
     * @return void
     */
    private function renderLogin(Response $response, ?string $error = null): void
    {
        $response->render(__DIR__ . '/../../views/auth/login.php', ['error' => $error]);
    }

    /**
     * @param  Response  $response
     * @param  string|null  $error
     * @return void
     */
    private function renderRegister(Response $response, ?string $error = null): void
    {
        $response->render(__DIR__ . '/../../views/auth/register.php', ['error' => $error]);
    }
}
