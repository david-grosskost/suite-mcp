<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Deletes what is over: Passport's tokens, web sessions, cache entries. The
 * database driver only deletes a cache entry when it is read again.
 */
#[Signature('data:prune')]
#[Description('Delete the expired tokens, sessions and cache entries')]
class PruneData extends Command
{
    public function handle(): int
    {
        $lifetime = config('session.lifetime');

        DB::table('sessions')
            ->where('last_activity', '<', now()->subMinutes(is_int($lifetime) ? $lifetime : 120)->getTimestamp())
            ->delete();
        DB::table('cache')->where('expiration', '<', now()->getTimestamp())->delete();
        DB::table('cache_locks')->where('expiration', '<', now()->getTimestamp())->delete();

        return $this->call('passport:purge');
    }
}
