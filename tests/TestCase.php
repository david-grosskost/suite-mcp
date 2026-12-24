<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Saloon\Config;
use Saloon\Http\Faking\MockClient;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No real call, whatever the client: SuiteCRM is always simulated.
        Http::preventStrayRequests();
        Config::preventStrayRequests();

        $this->createPassportKeys();
    }

    protected function tearDown(): void
    {
        MockClient::destroyGlobal();

        parent::tearDown();
    }

    /**
     * Passport's keys, once per machine: creating them takes a while.
     */
    private function createPassportKeys(): void
    {
        $folder = config('suitecrm.data_path');
        assert(is_string($folder));

        if (! is_dir($folder)) {
            mkdir($folder, 0700, recursive: true);
        }

        // Several test processes may start together.
        $lock = fopen("{$folder}/keys.lock", 'c');
        assert($lock !== false);
        flock($lock, LOCK_EX);

        if (! file_exists(Passport::keyPath('oauth-private.key'))) {
            $this->artisan('passport:keys', ['--length' => 2048]);
        }

        fclose($lock);
    }
}
