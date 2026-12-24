<?php

namespace App\Actions\Authentication;

use App\Http\Integrations\SuiteCrm\SuiteCrmOAuth;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/**
 * Prepares a sign-in at SuiteCRM: a single-use "state" ties the answer to this
 * browser, the PKCE verifier ties the code to this server.
 */
final readonly class StartSignIn
{
    public const string SESSION_KEY = 'suitecrm_sign_in';

    public function __construct(private SuiteCrmOAuth $oauth) {}

    /**
     * @return string Address of SuiteCRM's authorization page
     */
    public function handle(Session $session): string
    {
        $state = Str::random(40);
        $verifier = Str::random(64);

        $session->put(self::SESSION_KEY, ['state' => $state, 'verifier' => $verifier]);

        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return $this->oauth->authorizationUrl($state, $challenge);
    }
}
