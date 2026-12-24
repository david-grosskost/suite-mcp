<?php

namespace App\Actions\Authentication;

use App\Exceptions\ConnectionLost;
use App\Exceptions\SuiteCrmUnreachable;
use App\Http\Integrations\SuiteCrm\SuiteCrmOAuth;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Gives a valid SuiteCRM access token for a person, refreshed if needed.
 *
 * The refresh token changes at each use: two calls refreshing at the same time
 * would sign the person out. One lock per person, then the tokens are read
 * again in the database, where the other call may have just put new ones.
 */
final readonly class RenewSuiteCrmTokens
{
    /** Renewed this long before its end: the time of a call. */
    private const int MARGIN_SECONDS = 60;

    /** Longer than the longest answer of the token endpoint. */
    private const int LOCK_SECONDS = 60;

    private const int WAIT_SECONDS = 30;

    public function __construct(private SuiteCrmOAuth $oauth, private DisconnectUser $disconnect) {}

    /**
     * @param  string|null  $refused  Access token SuiteCRM has just refused, whatever its end
     */
    public function handle(User $user, #[\SensitiveParameter] ?string $refused = null): string
    {
        $token = $this->usable($user, $refused);

        if ($token !== null) {
            return $token;
        }

        $lock = Cache::lock("suitecrm-tokens:{$user->id}", self::LOCK_SECONDS);

        try {
            $lock->block(self::WAIT_SECONDS);
        } catch (LockTimeoutException) {
            throw new SuiteCrmUnreachable;
        }

        try {
            return $this->refresh($user, $refused);
        } finally {
            $lock->release();
        }
    }

    private function refresh(User $user, #[\SensitiveParameter] ?string $refused): string
    {
        $user->refresh();
        $token = $this->usable($user, $refused);

        if ($token !== null) {
            return $token;
        }

        if ($user->suitecrm_refresh_token === null) {
            throw new ConnectionLost;
        }

        try {
            $tokens = $this->oauth->refresh($user->suitecrm_refresh_token);
        } catch (ConnectionLost $exception) {
            $this->disconnect->handle($user);

            throw $exception;
        }

        $user->update([
            'suitecrm_access_token' => $tokens->accessToken,
            'suitecrm_refresh_token' => $tokens->refreshToken,
            'suitecrm_token_expires_at' => $tokens->expiresAt,
        ]);

        return $tokens->accessToken;
    }

    /**
     * The person's access token, unless it is missing, over or refused.
     */
    private function usable(User $user, #[\SensitiveParameter] ?string $refused): ?string
    {
        $token = $user->suitecrm_access_token;

        if ($token === null || $token === $refused) {
            return null;
        }

        return $user->suitecrm_token_expires_at?->isAfter(now()->addSeconds(self::MARGIN_SECONDS)) === true
            ? $token
            : null;
    }
}
