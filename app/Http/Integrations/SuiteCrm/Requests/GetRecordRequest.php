<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

/**
 * One record. This is the reading that checks every right of the person.
 */
final class GetRecordRequest extends ReadRequest
{
    public function __construct(public readonly string $module, public readonly string $id) {}

    public function resolveEndpoint(): string
    {
        return '/V8/module/'.rawurlencode($this->module).'/'.rawurlencode($this->id);
    }
}
