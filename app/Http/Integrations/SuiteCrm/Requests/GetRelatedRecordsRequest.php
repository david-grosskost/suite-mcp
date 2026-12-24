<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

/**
 * A page of the records tied to another one by a link.
 */
final class GetRelatedRecordsRequest extends ReadRequest
{
    public function __construct(
        public readonly string $module,
        public readonly string $id,
        public readonly string $link,
        public readonly int $size,
        public readonly int $page = 1,
        public readonly ?string $sort = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/V8/module/'.rawurlencode($this->module).'/'.rawurlencode($this->id)
            .'/relationships/'.rawurlencode($this->link);
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return array_filter([
            'page' => ['size' => $this->size, 'number' => $this->page],
            'sort' => $this->sort,
        ]);
    }
}
