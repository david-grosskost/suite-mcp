<?php

namespace App\Http\Integrations\SuiteCrm;

use App\Exceptions\ConnectionLost;
use App\Exceptions\SuiteCrmRejected;
use App\Exceptions\SuiteCrmUnreachable;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Identity;
use App\Http\Integrations\SuiteCrm\Data\TokenSet;
use App\Http\Integrations\SuiteCrm\Requests\CurrentUserRequest;
use App\Http\Integrations\SuiteCrm\Requests\TokenRequest;
use App\Support\Json;
use App\Support\SuiteCrm\Settings;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Response;

/**
 * The OAuth exchange with SuiteCRM (authorization code with PKCE): this app is
 * the client. Nothing of it is ever passed on to Claude.
 */
final readonly class SuiteCrmOAuth
{
    public function __construct(private Settings $settings) {}

    /**
     * Page of SuiteCRM where the person signs in and accepts.
     */
    public function authorizationUrl(string $state, string $codeChallenge): string
    {
        return $this->settings->authorizationUrl().'?'.http_build_query([
            'module' => 'OAuth2AuthCodes',
            'action' => 'authorize',
            'response_type' => 'code',
            'client_id' => $this->settings->clientId,
            'redirect_uri' => route('suitecrm.callback'),
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    public function exchangeCode(#[\SensitiveParameter] string $code, #[\SensitiveParameter] string $codeVerifier): TokenSet
    {
        $response = $this->requestTokens([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => route('suitecrm.callback'),
            'code_verifier' => $codeVerifier,
        ]);

        return $response->successful()
            ? TokenSet::fromResponse(self::document($response))
            : throw $this->failure($response, new SuiteCrmRejected);
    }

    /**
     * @throws ConnectionLost when SuiteCRM no longer accepts this refresh token
     */
    public function refresh(#[\SensitiveParameter] string $refreshToken): TokenSet
    {
        $response = $this->requestTokens([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        return $response->successful()
            ? TokenSet::fromResponse(self::document($response))
            : throw $this->failure($response, new ConnectionLost);
    }

    public function identity(#[\SensitiveParameter] string $accessToken): Identity
    {
        try {
            $response = (new SuiteCrmConnector($this->settings, $accessToken))->send(new CurrentUserRequest);
        } catch (FatalRequestException) {
            throw new SuiteCrmUnreachable;
        }

        return $response->successful()
            ? Identity::fromResponse(self::document($response))
            : throw $this->failure($response, new SuiteCrmRejected);
    }

    /**
     * Asks for tokens with a code that cannot exist: what SuiteCRM answers tells
     * whether it knows the client. Returns its error code, or null when it does
     * not answer as an OAuth server.
     */
    public function probeClient(?string $redirectUri = null): ?string
    {
        $error = Json::string(self::document($this->requestTokens(array_filter([
            'grant_type' => 'authorization_code',
            'code' => 'suite-mcp-check',
            'redirect_uri' => $redirectUri,
        ]))), 'error');

        return $error === '' ? null : $error;
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private function requestTokens(#[\SensitiveParameter] array $parameters): Response
    {
        try {
            return (new SuiteCrmConnector($this->settings))->send(new TokenRequest([
                ...$parameters,
                'client_id' => $this->settings->clientId,
                'client_secret' => $this->settings->clientSecret,
            ]));
        } catch (FatalRequestException) {
            throw new SuiteCrmUnreachable;
        }
    }

    /**
     * A wrong client secret or a failure of the server says nothing about the
     * person: only a real refusal is reported as such.
     */
    private function failure(Response $response, ToolException $refusal): ToolException
    {
        $error = Json::string(self::document($response), 'error');
        $description = Json::string(self::document($response), 'error_description');

        return match (true) {
            $error === 'invalid_client' => new ToolException('misconfigured'),
            // A person disabled in SuiteCRM, or a token it deleted: status 500.
            $error === 'unknown_error' && preg_match('/not authorized|not found/i', $description) === 1 => $refusal,
            $response->serverError(), $response->redirect(), $error === '' && ! $response->clientError() => new SuiteCrmUnreachable,
            default => $refusal,
        };
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function document(Response $response): array
    {
        return Json::array(json_decode($response->body(), true));
    }
}
