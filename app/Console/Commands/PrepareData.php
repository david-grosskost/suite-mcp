<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Passport\Passport;

/**
 * Prepares the data volume: the SQLite file, its tables and Passport's keys.
 * Run at each start of the app container: what exists is kept.
 */
#[Signature('data:prepare')]
#[Description('Create or update the database and the OAuth keys in the data volume')]
class PrepareData extends Command
{
    public function handle(): int
    {
        $database = config('database.connections.sqlite.database');

        if (is_string($database) && $database !== ':memory:' && ! file_exists($database)) {
            touch($database);
            // Holds encrypted tokens: for the server's user only.
            chmod($database, 0600);
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        // Signs the tokens given to Claude: changing them signs everyone out.
        if (! file_exists(Passport::keyPath('oauth-private.key'))) {
            return $this->call('passport:keys');
        }

        return self::SUCCESS;
    }
}
