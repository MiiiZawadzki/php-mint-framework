<?php

declare(strict_types=1);

use Tests\Support\TestBrowser;
use Tests\Support\TestServer;

beforeEach(function () {
    $this->server = new TestServer();
});

afterEach(function () {
    $this->server->stop();
});

describe('migrate.php', function () {
    it('runs and rolls back migrations', function () {
        expect($this->server->migrate()['output'])->toContain('Running migration: create_users_table');
        expect($this->server->migrate())->toBe(['output' => "Nothing to migrate.\n", 'exitCode' => 0]);
        expect($this->server->migrate('rollback')['output'])->toContain('Rolling back migration');
    });

    it('refuses an unknown command', function () {
        expect($this->server->migrate('wrong')['exitCode'])->toBe(1);
    });

    it('hides the details from visitors when it was not run yet', function () {
        $this->server->start();
        $account = ['username' => 'anna', 'password' => 'secret1'];
        $browser = new TestBrowser($this->server->url);

        $web = $browser->submitForm('/login', $account);
        expect($web->status)->toBe(500);
        expect($web->body)->toBe('Something went wrong. Please try again later.');

        $api = $browser->postJson('/api/login', $account);
        expect($api->status)->toBe(500);
        expect($api->json())->toBe(['error' => 'Something went wrong.']);

        expect($this->server->log())->toContain('no such table: users');
    });
});
