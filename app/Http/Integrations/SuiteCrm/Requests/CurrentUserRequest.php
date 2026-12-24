<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

/**
 * The person the token belongs to.
 */
final class CurrentUserRequest extends ReadRequest
{
    public function resolveEndpoint(): string
    {
        return '/V8/current-user';
    }
}
