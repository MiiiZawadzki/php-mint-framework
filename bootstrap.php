<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Mint\Core\Auth\Auth;
use Mint\Core\Container;
use Mint\Core\ErrorHandler;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;
use Mint\Core\Http\Router;
use Mint\Core\Http\SessionManager;

// In the terminal (migrate.php) PHP's own error messages are more useful
if (PHP_SAPI !== 'cli') {
    ErrorHandler::register();
}

$container = Container::getInstance();

$container->singleton(Request::class);
$container->singleton(Response::class);
$container->singleton(SessionManager::class);
$container->singleton(Router::class);
$container->singleton(Auth::class);

// Load routes
require __DIR__ . '/routes/web.php';
require __DIR__ . '/routes/api.php';

return $container;
