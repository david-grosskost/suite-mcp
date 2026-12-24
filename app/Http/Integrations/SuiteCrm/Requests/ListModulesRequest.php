<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

/**
 * The modules the person can see, with their rights on each.
 */
final class ListModulesRequest extends ReadRequest
{
    public function resolveEndpoint(): string
    {
        return '/V8/meta/modules';
    }
}
