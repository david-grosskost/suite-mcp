<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

final class CreateRecordRequest extends WriteRequest
{
    /**
     * @param  array<string, string>  $values
     */
    public function __construct(public readonly string $module, public readonly array $values) {}

    public function resolveEndpoint(): string
    {
        return '/V8/module';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return ['data' => ['type' => $this->module, 'attributes' => $this->values]];
    }
}
