<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

/**
 * Ties two existing records together by a link of the first one.
 */
final class LinkRecordsRequest extends WriteRequest
{
    public function __construct(
        public readonly string $module,
        public readonly string $id,
        public readonly string $link,
        public readonly string $relatedModule,
        public readonly string $relatedId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/V8/module/'.rawurlencode($this->module).'/'.rawurlencode($this->id)
            .'/relationships/'.rawurlencode($this->link);
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return ['data' => ['type' => $this->relatedModule, 'id' => $this->relatedId]];
    }
}
