<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;

/**
 * SuiteCRM's token endpoint: a code or a refresh token against new tokens. Both
 * work only once: never sent twice.
 */
final class TokenRequest extends Request implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    /**
     * @param  array<string, string>  $parameters
     */
    public function __construct(#[\SensitiveParameter] private readonly array $parameters) {}

    public function resolveEndpoint(): string
    {
        return '/access_token';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Accept' => 'application/json'];
    }

    /**
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return $this->parameters;
    }
}
