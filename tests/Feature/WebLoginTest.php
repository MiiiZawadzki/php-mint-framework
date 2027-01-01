<?php

declare(strict_types=1);

use Tests\Support\TestBrowser;
use Tests\Support\TestServer;

const ANNA = ['username' => 'anna', 'password' => 'secret1', 'password_confirmation' => 'secret1'];

beforeEach(function () {
    $this->server = new TestServer();
    $this->server->migrate();
    $this->server->start();
    $this->browser = new TestBrowser($this->server->url);
});

afterEach(function () {
    $log = $this->server->log();
    $this->server->stop();

    expect($log)->not->toMatch('/Exception|Error|Warning|Deprecated/');
});

describe('Web login', function () {
    it('registers, logs out and logs in again', function () {
        $response = $this->browser->submitForm('/register', ANNA);
        expect($response->status)->toBe(302);
        expect($response->header('Location'))->toBe('/dashboard');
        expect($this->browser->get('/dashboard')->body)->toContain('anna');

        $response = $this->browser->submitForm('/dashboard', action: '/logout');
        expect($response->header('Location'))->toBe('/login');
        expect($this->browser->get('/dashboard')->header('Location'))->toBe('/login');

        $response = $this->browser->submitForm('/login', ANNA);
        expect($response->header('Location'))->toBe('/dashboard');
        expect($this->browser->get('/dashboard')->status)->toBe(200);
        expect($this->browser->get('/login')->header('Location'))->toBe('/dashboard');
    });

    it('shows an error for wrong input', function () {
        $this->browser->submitForm('/register', ANNA);
        $visitor = new TestBrowser($this->server->url);

        expect($visitor->submitForm('/register', ANNA)->body)->toContain('Username already taken.');
        expect($visitor->submitForm('/login', [...ANNA, 'password' => 'wrong'])->body)
            ->toContain('Invalid username or password.');
        expect($visitor->submitForm('/login', ['username' => ['a'], 'password' => 'b'])->body)
            ->toContain('Username and password are required.');
        expect($visitor->get('/dashboard')->status)->toBe(302);
    });

    it('shows a username with HTML as plain text', function () {
        $this->browser->submitForm('/register', [...ANNA, 'username' => '<script>alert(1)</script>']);

        expect($this->browser->get('/dashboard')->body)
            ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
            ->not->toContain('<script>alert(1)');
    });
});

describe('Styles', function () {
    it('are served next to the app', function () {
        $response = $this->browser->get('/assets/style.css');

        expect($response->status)->toBe(200);
        expect($response->header('Content-Type'))->toStartWith('text/css');
    });
});

describe('Session cookie', function () {
    it('is hidden from JavaScript and from forms on other sites', function () {
        $cookie = $this->browser->get('/login')->header('Set-Cookie');

        expect($cookie)->toContain('HttpOnly')->toContain('SameSite=Lax')->not->toContain('secure');
    });

    it('is sent only over HTTPS when the visitor uses HTTPS', function () {
        $cookie = $this->browser->get('/login', ['X-Forwarded-Proto' => 'https'])->header('Set-Cookie');

        expect($cookie)->toContain('secure');
    });

    it('is not set before it is needed', function () {
        expect($this->browser->get('/')->header('Set-Cookie'))->toBeNull();
    });

    it('gets a new ID at login and at logout, and the old one stops working', function () {
        $this->browser->get('/login');
        $before = $this->browser->cookies;
        $this->browser->submitForm('/register', ANNA);
        $loggedIn = $this->browser->cookies;
        $this->browser->submitForm('/dashboard', action: '/logout');

        expect($loggedIn)->not->toBe($before);
        expect($this->browser->cookies)->not->toBe($loggedIn);

        foreach ([$before, $loggedIn] as $old) {
            $attacker = new TestBrowser($this->server->url);
            $attacker->cookies = $old;
            expect($attacker->get('/dashboard')->status)->toBe(302);
        }
    });

    it('does not accept an ID made up by someone else', function () {
        $this->browser->cookies = ['PHPSESSID' => 'madeup123'];
        $this->browser->get('/login');

        expect($this->browser->cookies['PHPSESSID'])->not->toBe('madeup123');
    });
});

describe('A form from another site', function () {
    it('is blocked', function () {
        $this->browser->submitForm('/register', ANNA);

        expect($this->browser->post('/logout')->status)->toBe(403);
        expect($this->browser->post('/logout', ['_token' => 'wrong'])->status)->toBe(403);
        expect($this->browser->get('/dashboard')->status)->toBe(200);
    });

    it('does not get a cookie that would log the visitor out', function () {
        // The browser sends a form from another site without the session cookie
        foreach (['/logout', '/login', '/api/login'] as $path) {
            expect($this->browser->post($path, ['_token' => 'wrong'])->header('Set-Cookie'))->toBeNull();
        }
    });
});
