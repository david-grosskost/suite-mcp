<?php

namespace App\Actions\Authentication;

use App\Http\Integrations\SuiteCrm\SuiteCrmOAuth;
use App\Models\User;

/**
 * Turns SuiteCRM's authorization code into a known person, with their tokens.
 */
final readonly class CompleteSignIn
{
    public function __construct(private SuiteCrmOAuth $oauth) {}

    public function handle(#[\SensitiveParameter] string $code, #[\SensitiveParameter] string $codeVerifier): User
    {
        $tokens = $this->oauth->exchangeCode($code, $codeVerifier);
        $identity = $this->oauth->identity($tokens->accessToken);

        return User::query()->updateOrCreate(['suitecrm_user_id' => $identity->id], [
            'user_name' => $identity->userName,
            'name' => $identity->name,
            'email' => $identity->email,
            'suitecrm_access_token' => $tokens->accessToken,
            'suitecrm_refresh_token' => $tokens->refreshToken,
            'suitecrm_token_expires_at' => $tokens->expiresAt,
        ]);
    }
}
