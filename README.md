# PHP Mint

A small PHP framework with a demo app. I built it as a learning project, to see
how the parts of a framework work from the inside. It uses plain PHP, with no
packages except for the tests.

**The framework** (`core/`)

- **Router** with parameters, groups and middleware
- **Container** that creates objects together with everything they need
- **Login** with sessions for pages and tokens for the API
- **Migrations** for SQLite that can be rolled back
- **Error handler** that logs the details and hides them from visitors

**The demo app** (`app/`) has registration, login, a dashboard and a small JSON API.

## Run it

You need PHP **8.3+** with the `pdo_sqlite` and `mbstring` extensions, and
[Composer](https://getcomposer.org/).

```bash
git clone https://github.com/MiiiZawadzki/php-mint-framework.git
cd php-mint-framework
composer install
php migrate.php
php -S localhost:8000 -t public
```

Then open <http://localhost:8000>.

## Add a page

A page needs a route, a controller and a view.

`routes/web.php`

```php
Route::get('/hello/{name}', [\App\Controllers\HelloController::class, 'show']);
```

`app/Controllers/HelloController.php`

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use Mint\Core\Auth\Auth;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;

class HelloController
{
    // The container sees the type and passes the right object
    public function __construct(private readonly Auth $auth)
    {
    }

    public function show(Request $request, Response $response, string $name): void
    {
        $response->render(__DIR__ . '/../../views/hello.php', [
            'name' => $name,
            'isLoggedIn' => $this->auth->check(),
        ]);
    }
}
```

`views/hello.php`

```php
<h1>Hello, <?= htmlspecialchars($name) ?>!</h1>
<p><?= $isLoggedIn ? 'You are logged in.' : 'You are a guest.' ?></p>
```

Open <http://localhost:8000/hello/anna> to see it. Always print data from users
with `htmlspecialchars()`, as above.

## Forms

Put the form's route inside the `CsrfMiddleware` group in `routes/web.php`, and
add `csrf_field()` to every form that uses `POST`. Without it the app answers
with 403, because the form could come from another site.

```php
<form method="POST" action="/logout">
    <?= csrf_field() ?>
    <button type="submit">Log out</button>
</form>
```

JavaScript can send the same token in the `X-CSRF-Token` header.

## Middleware

Middleware runs before the controller and decides if the request may go on.

| Middleware          | What it does                                       |
| ------------------- | -------------------------------------------------- |
| `CsrfMiddleware`    | Blocks forms sent from other sites                 |
| `AuthMiddleware`    | Sends visitors who are not logged in to `/login`   |
| `GuestMiddleware`   | Sends logged-in users to `/dashboard`              |
| `ApiAuthMiddleware` | Lets in only API requests with a valid token       |

To write your own, implement `MiddlewareInterface` and call `$next()` to let the
request through. Use it for one or more routes like this:

```php
Route::middleware([AuthMiddleware::class], function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
});
```

## API

| Method and path      | Token | What it does                       |
| -------------------- | ----- | ---------------------------------- |
| `GET /api/ping`      | no    | Checks that the app works          |
| `POST /api/register` | no    | Creates a user and returns a token |
| `POST /api/login`    | no    | Returns a new token                |
| `GET /api/user`      | yes   | Returns the logged-in user         |
| `POST /api/logout`   | yes   | Cancels the token                  |

```bash
curl http://localhost:8000/api/register \
  -d '{"username": "anna", "password": "secret1", "password_confirmation": "secret1"}'

curl http://localhost:8000/api/user -H "Authorization: Bearer YOUR_TOKEN"
```

A token works for 30 days. Each user has one, so a new login replaces the old
token. The database stores only its hash.

## Database

```bash
php migrate.php             # run new migrations
php migrate.php rollback    # undo the last one
```

Migrations are files in `database/Migrations/`. They run in the order of their
names, so each name starts with a date. Each one runs completely or not at all.

The app uses `database/database.sqlite`. To use another file, set `DB_PATH` to
its full path, both for `migrate.php` and for the server.

## Tests

```bash
composer test
```

Some tests check single classes. Others start the real app with a temporary
database and use it over HTTP. GitHub runs them all on PHP 8.3 and 8.6.

## Folders

```
public/       entry point, styles and scripts
routes/       pages (web.php) and API (api.php)
app/          the demo app: controllers, input checks, user model
core/         the framework
views/        HTML templates
database/     migrations and the SQLite file
tests/        Pest tests
```

## Known limits

This is a learning project, not a replacement for Laravel or Symfony.

- There is no limit on wrong login attempts.
- Only SQLite is supported.
- `HEAD` requests and wrong methods get a 404 answer.
- The login in `core/` uses the demo app's `User` class.
