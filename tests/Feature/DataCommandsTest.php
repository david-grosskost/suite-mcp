<?php

use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

it('keeps the existing keys when the container starts again', function (): void {
    $before = file_get_contents(Passport::keyPath('oauth-private.key'));

    $this->artisan('data:prepare')->assertSuccessful();

    expect(file_get_contents(Passport::keyPath('oauth-private.key')))->toBe($before);
});

it('deletes the expired sessions and cache entries only', function (): void {
    DB::table('sessions')->insert([
        ['id' => 'old', 'payload' => '', 'last_activity' => now()->subDays(2)->getTimestamp()],
        ['id' => 'recent', 'payload' => '', 'last_activity' => now()->getTimestamp()],
    ]);
    DB::table('cache')->insert([
        ['key' => 'old', 'value' => '', 'expiration' => now()->subMinute()->getTimestamp()],
        ['key' => 'recent', 'value' => '', 'expiration' => now()->addMinute()->getTimestamp()],
    ]);

    $this->artisan('data:prune')->assertSuccessful();

    expect(DB::table('sessions')->pluck('id')->all())->toBe(['recent'])
        ->and(DB::table('cache')->pluck('key')->all())->toBe(['recent']);
});
