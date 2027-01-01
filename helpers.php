<?php

declare(strict_types=1);

use Mint\Core\Auth\Auth;
use Mint\Core\Container;
use Mint\Core\Http\Csrf;

if (!function_exists('app')) {
    /**
     * Get container instance or resolve a service.
     *
     * @param  string|null  $abstract
     *
     * @return mixed
     * @throws ReflectionException
     */
    function app(?string $abstract = null): mixed
    {
        $container = Container::getInstance();

        return $abstract ? $container->make($abstract) : $container;
    }
}

if (!function_exists('auth')) {
    /**
     * Get the Auth service instance.
     *
     * @return Auth
     * @throws ReflectionException
     */
    function auth(): Auth
    {
        return app(Auth::class);
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Get the hidden CSRF field. Every form that uses POST needs it.
     *
     * @return string
     * @throws ReflectionException
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . app(Csrf::class)->token() . '">';
    }
}

if (!function_exists('app_version')) {
    /**
     * Get application version from composer.json.
     *
     * @return string
     */
    function app_version(): string
    {
        $composerPath = __DIR__ . '/composer.json';

        if (!file_exists($composerPath)) {
            return '0.0.0';
        }

        $composerData = json_decode(file_get_contents($composerPath), true);

        return $composerData['version'] ?? '0.0.0';
    }
}
