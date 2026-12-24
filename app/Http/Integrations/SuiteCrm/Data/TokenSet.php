<?php

namespace App\Http\Integrations\SuiteCrm\Data;

use App\Exceptions\SuiteCrmRejected;
use App\Support\Json;
use Carbon\CarbonImmutable;

/**
 * What SuiteCRM's token endpoint gives. The refresh token changes at each use.
 */
final readonly class TokenSet
{
    public function __construct(
        #[\SensitiveParameter] public string $accessToken,
        #[\SensitiveParameter] public string $refreshToken,
        public CarbonImmutable $expiresAt,
    ) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromResponse(#[\SensitiveParameter] array $data): self
    {
        $accessToken = Json::string($data, 'access_token');
        $refreshToken = Json::string($data, 'refresh_token');
        $lifetime = Json::integer($data, 'expires_in');

        if ($accessToken === '' || $refreshToken === '' || $lifetime <= 0) {
            throw new SuiteCrmRejected;
        }

        return new self($accessToken, $refreshToken, CarbonImmutable::now()->addSeconds($lifetime));
    }
}
