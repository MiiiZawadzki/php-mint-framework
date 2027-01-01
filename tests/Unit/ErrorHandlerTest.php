<?php

declare(strict_types=1);

/**
 * Runs code with the error handler on, in a separate PHP process.
 *
 * @return array{output: string, log: string}
 */
function runWithErrorHandler(string $uri, string $code): array
{
    $setup = 'require ' . var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true) . ';'
        . '$_SERVER["REQUEST_URI"] = ' . var_export($uri, true) . ';'
        . 'Mint\Core\ErrorHandler::register();';

    $process = proc_open(
        [PHP_BINARY, '-d', 'error_log=', '-r', $setup . $code],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
    );
    $result = ['output' => stream_get_contents($pipes[1]), 'log' => stream_get_contents($pipes[2])];
    proc_close($process);

    return $result;
}

describe('ErrorHandler', function () {
    it('shows a short message and logs the details', function () {
        $result = runWithErrorHandler('/login', 'throw new RuntimeException("database is broken");');

        expect($result['output'])->toBe('Something went wrong. Please try again later.');
        expect($result['log'])->toContain('database is broken');
    });

    it('answers API requests with JSON', function () {
        $result = runWithErrorHandler('/api/login', 'throw new RuntimeException("database is broken");');

        expect($result['output'])->toBe('{"error":"Something went wrong."}');
    });

    it('throws away a half-finished page', function () {
        $result = runWithErrorHandler('/', 'ob_start(); echo "half a page"; echo $missing;');

        expect($result['output'])->toBe('Something went wrong. Please try again later.');
        expect($result['log'])->toContain('Undefined variable $missing');
    });

    it('answers after a fatal error', function () {
        $result = runWithErrorHandler('/', 'ini_set("memory_limit", "8M"); ob_start(); str_repeat("a", 99999999);');

        expect($result['output'])->toBe('Something went wrong. Please try again later.');
        expect($result['log'])->toContain('Allowed memory size');
    });

    it('keeps passwords out of the log', function () {
        $code = 'function login($password) { throw new RuntimeException("failed"); } login("secret1");';
        $result = runWithErrorHandler('/login', $code);

        expect($result['log'])->toContain('login()')->not->toContain('secret1');
    });
});
