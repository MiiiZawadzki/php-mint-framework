<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Runs the real app on PHP's built-in server, with its own empty database.
 * Everything it writes goes to a temporary folder that stop() deletes.
 */
class TestServer
{
    public readonly string $url;
    private readonly string $directory;

    /** @var resource|null */
    private $process = null;

    public function __construct()
    {
        $this->directory = sys_get_temp_dir() . '/mint-test-' . bin2hex(random_bytes(8));
        mkdir($this->directory);

        // Port 0 = let the system pick a free one
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->url = 'http://' . stream_socket_get_name($socket, false);
        fclose($socket);
    }

    /**
     * Run migrate.php the same way as in the terminal.
     *
     * @return array{output: string, exitCode: int}
     */
    public function migrate(string ...$arguments): array
    {
        $process = $this->run(['migrate.php', ...$arguments], ['pipe', 'w'], $pipes);
        $output = stream_get_contents($pipes[1]);

        return ['output' => $output, 'exitCode' => proc_close($process)];
    }

    public function start(): void
    {
        $address = substr($this->url, strlen('http://'));
        $this->process = $this->run(
            ['-d', "session.save_path={$this->directory}", '-S', $address, '-t', 'public', 'public/index.php'],
            ['file', $this->directory . '/output.log', 'a'],
        );

        for ($i = 0; $i < 250; $i++) {
            // PHP writes "Development Server (...) started" when it is ready
            if (str_contains($this->log(), ') started')) {
                return;
            }
            usleep(20_000);
        }

        throw new RuntimeException('The test server did not start: ' . $this->log());
    }

    public function stop(): void
    {
        if ($this->process !== null) {
            proc_terminate($this->process);
            proc_close($this->process);
            $this->process = null;
        }

        array_map(unlink(...), glob($this->directory . '/*'));
        rmdir($this->directory);
    }

    /**
     * Get everything the server wrote to its log, including PHP errors.
     */
    public function log(): string
    {
        return (string)file_get_contents($this->directory . '/output.log');
    }

    /**
     * @param  array<int, string>  $arguments
     * @param  array<int, string>  $output
     *
     * @return resource
     */
    private function run(array $arguments, array $output, ?array &$pipes = null)
    {
        return proc_open(
            [PHP_BINARY, ...$arguments],
            [1 => $output, 2 => $output],
            $pipes,
            dirname(__DIR__, 2),
            [...getenv(), 'DB_PATH' => $this->directory . '/test.sqlite'],
        );
    }
}
