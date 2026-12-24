<?php

namespace App\Actions\Authentication;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/**
 * Forgets a person's SuiteCRM tokens and revokes those given to Claude: the
 * next call to /mcp is answered 401, and Claude offers to sign in again.
 */
final readonly class DisconnectUser
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->update([
                'suitecrm_access_token' => null,
                'suitecrm_refresh_token' => null,
                'suitecrm_token_expires_at' => null,
            ]);

            $tokens = Passport::token()->newQuery()->where('user_id', $user->id);

            Passport::refreshToken()->newQuery()
                ->whereIn('access_token_id', $tokens->clone()->select('id'))
                ->update(['revoked' => true]);
            Passport::authCode()->newQuery()->where('user_id', $user->id)->update(['revoked' => true]);
            $tokens->update(['revoked' => true]);
        });
    }
}
