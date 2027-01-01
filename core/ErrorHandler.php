<?php

declare(strict_types=1);

namespace Mint\Core;

use ErrorException;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;
use Throwable;

/**
 * Writes errors to the PHP log and shows visitors only a short message.
 */
class ErrorHandler
{
    /**
     * Start handling all errors.
     *
     * @return void
     */
    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        // Keep function arguments, such as passwords, out of the log
        ini_set('zend.exception_ignore_args', '1');

        set_error_handler(self::handleError(...));
        set_exception_handler(self::handleException(...));
        register_shutdown_function(self::handleShutdown(...));
    }

    /**
     * Turn PHP warnings into exceptions, so they don't go unnoticed.
     *
     * @param  int  $level
     * @param  string  $message
     * @param  string  $file
     * @param  int  $line
     *
     * @return bool
     * @throws ErrorException
     */
    private static function handleError(int $level, string $message, string $file, int $line): bool
    {
        $isSilenced = (error_reporting() & $level) === 0;
        $isDeprecation = in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true);

        // false = let PHP handle it: deprecations are only logged
        if ($isSilenced || $isDeprecation) {
            return false;
        }

        throw new ErrorException($message, 0, $level, $file, $line);
    }

    /**
     * Log an exception that nobody caught and answer with an error.
     *
     * @param  Throwable  $exception
     *
     * @return void
     */
    private static function handleException(Throwable $exception): void
    {
        error_log((string)$exception);
        self::respond();
    }

    /**
     * Answer after a fatal error, such as running out of memory. PHP logs these itself.
     *
     * @return void
     */
    private static function handleShutdown(): void
    {
        $error = error_get_last();
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];

        if ($error !== null && in_array($error['type'], $fatal, true)) {
            self::respond();
        }
    }

    /**
     * Send the error message: JSON for the API, plain text for web pages.
     *
     * @return void
     */
    private static function respond(): void
    {
        // Throw away the half-finished page
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (headers_sent()) {
            return;
        }

        $response = new Response();

        if (str_starts_with((new Request())->getUri(), '/api/')) {
            $response->send(['error' => 'Something went wrong.'], 500);
            return;
        }

        $response->setStatusCode(500);
        $response->setHeader('Content-Type', 'text/plain; charset=utf-8');
        echo 'Something went wrong. Please try again later.';
    }
}
