<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

use Saloon\Enums\Method;

final class UpdateRecordRequest extends WriteRequest
{
    protected Method $method = Method::PATCH;

    /**
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $module,
        public readonly string $id,
        public readonly array $values,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/V8/module';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return ['data' => ['type' => $this->module, 'id' => $this->id, 'attributes' => $this->values]];
    }
}
