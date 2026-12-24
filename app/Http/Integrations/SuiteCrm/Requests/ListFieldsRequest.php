<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

/**
 * The fields and links of a module.
 */
final class ListFieldsRequest extends ReadRequest
{
    public function __construct(public readonly string $module) {}

    public function resolveEndpoint(): string
    {
        return '/V8/meta/fields/'.rawurlencode($this->module);
    }
}
