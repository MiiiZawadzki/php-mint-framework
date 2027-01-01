<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * A tiny browser: sends requests and remembers cookies. It doesn't follow redirects.
 */
class TestBrowser
{
    /** @var array<string, string> */
    public array $cookies = [];

    public function __construct(private readonly string $url)
    {
    }

    public function get(string $path, array $headers = []): TestResponse
    {
        return $this->send('GET', $path, $headers);
    }

    /**
     * Send form fields exactly as given, without a CSRF token.
     */
    public function post(string $path, array $fields = [], array $headers = []): TestResponse
    {
        $headers['Content-Type'] = 'application/x-www-form-urlencoded';

        return $this->send('POST', $path, $headers, http_build_query($fields));
    }

    /**
     * Open a page, fill in its form and send it, like a person would.
     */
    public function submitForm(string $page, array $fields = [], ?string $action = null): TestResponse
    {
        return $this->post($action ?? $page, [...$fields, '_token' => $this->get($page)->csrfToken()]);
    }

    public function postJson(string $path, array $data = [], ?string $token = null): TestResponse
    {
        $headers = ['Content-Type' => 'application/json'];
        if ($token !== null) {
            $headers['Authorization'] = "Bearer {$token}";
        }

        return $this->send('POST', $path, $headers, json_encode($data));
    }

    private function send(string $method, string $path, array $headers, string $body = ''): TestResponse
    {
        if ($this->cookies !== []) {
            $headers['Cookie'] = http_build_query($this->cookies, '', '; ');
        }

        $stream = fopen($this->url . $path, 'r', false, stream_context_create(['http' => [
            'method' => $method,
            'header' => array_map(fn($name, $value) => "{$name}: {$value}", array_keys($headers), $headers),
            'content' => $body,
            'follow_location' => 0,
            'ignore_errors' => true,
        ]]));
        $response = new TestResponse(stream_get_meta_data($stream)['wrapper_data'], stream_get_contents($stream));
        fclose($stream);

        if (preg_match('/^([^=]+)=([^;]*)/', $response->header('Set-Cookie') ?? '', $matches)) {
            $this->cookies[$matches[1]] = $matches[2];
        }

        return $response;
    }
}

readonly class TestResponse
{
    public int $status;

    /**
     * @param  array<int, string>  $headers
     */
    public function __construct(private array $headers, public string $body)
    {
        $this->status = (int)explode(' ', $headers[0])[1];
    }

    public function header(string $name): ?string
    {
        foreach ($this->headers as $header) {
            if (stripos($header, "{$name}: ") === 0) {
                return substr($header, strlen($name) + 2);
            }
        }

        return null;
    }

    public function json(): mixed
    {
        return json_decode($this->body, true);
    }

    public function csrfToken(): ?string
    {
        return preg_match('/name="_token" value="([a-f0-9]{64})"/', $this->body, $matches) ? $matches[1] : null;
    }
}
