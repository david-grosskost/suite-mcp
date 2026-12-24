<?php

namespace App\Http\Integrations\SuiteCrm;

use App\Support\SuiteCrm\Settings;
use GuzzleHttp\RequestOptions;
use Saloon\Contracts\Authenticator;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Traits\Plugins\HasTimeout;

/**
 * The V8 API (JSON:API) of the SuiteCRM instance, and its OAuth token endpoint.
 * Called by SuiteCrmClient and SuiteCrmOAuth, which turn every failure into an
 * exception without the body of the answer.
 */
final class SuiteCrmConnector extends Connector
{
    use HasTimeout;

    protected int $connectTimeout;

    protected int $requestTimeout;

    public function __construct(private readonly Settings $settings, private readonly ?string $accessToken = null)
    {
        $this->connectTimeout = $settings->connectTimeout;
        $this->requestTimeout = $settings->timeout;
    }

    public function resolveBaseUrl(): string
    {
        return $this->settings->apiUrl();
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Accept' => 'application/vnd.api+json'];
    }

    /**
     * No redirection: a token must never follow one to another address.
     *
     * @return array<string, mixed>
     */
    protected function defaultConfig(): array
    {
        return [RequestOptions::ALLOW_REDIRECTS => false];
    }

    protected function defaultAuth(): ?Authenticator
    {
        return $this->accessToken === null ? null : new TokenAuthenticator($this->accessToken);
    }
}
