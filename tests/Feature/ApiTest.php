<?php

declare(strict_types=1);

use Tests\Support\TestBrowser;
use Tests\Support\TestServer;

beforeEach(function () {
    $this->account = ['username' => 'anna', 'password' => 'secret1', 'password_confirmation' => 'secret1'];
    $this->server = new TestServer();
    $this->server->migrate();
    $this->server->start();
    $this->api = new TestBrowser($this->server->url);
});

afterEach(function () {
    $log = $this->server->log();
    $this->server->stop();

    expect($log)->not->toMatch('/Exception|Error|Warning|Deprecated/');
});

describe('API', function () {
    it('registers, reads the user and logs out', function () {
        $response = $this->api->postJson('/api/register', $this->account);
        expect($response->status)->toBe(201);
        expect($response->json()['data']['expires_in'])->toBe(30 * 24 * 60 * 60);

        $token = $response->json()['data']['token'];
        $headers = ['Authorization' => "Bearer {$token}"];
        expect($this->api->get('/api/user', $headers)->json())->toBe(['data' => ['id' => 1, 'username' => 'anna']]);

        expect($this->api->postJson('/api/logout', token: $token)->status)->toBe(200);
        expect($this->api->get('/api/user', $headers)->status)->toBe(401);
        expect($this->api->cookies)->toBe([]);
    });

    it('logs in and replaces the previous token', function () {
        $first = $this->api->postJson('/api/register', $this->account)->json()['data']['token'];
        $second = $this->api->postJson('/api/login', $this->account)->json()['data']['token'];

        expect($this->api->get('/api/user', ['Authorization' => "Bearer {$first}"])->status)->toBe(401);
        expect($this->api->get('/api/user', ['Authorization' => "Bearer {$second}"])->status)->toBe(200);
    });

    it('answers wrong input with an error', function () {
        $this->api->postJson('/api/register', $this->account);

        expect($this->api->postJson('/api/register', $this->account)->status)->toBe(409);
        expect($this->api->postJson('/api/register', ['username' => ['a']])->status)->toBe(422);
        expect($this->api->postJson('/api/login', [...$this->account, 'password' => 'wrong'])->status)->toBe(401);
        expect($this->api->postJson('/api/logout')->status)->toBe(401);
    });

    it('does not accept a login from the website', function () {
        $this->api->submitForm('/register', $this->account);

        expect($this->api->get('/dashboard')->status)->toBe(200);
        expect($this->api->get('/api/user')->status)->toBe(401);
    });
});
