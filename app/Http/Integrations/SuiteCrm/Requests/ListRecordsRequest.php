<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

/**
 * A page of a module's records. The size is always sent: without it, SuiteCRM
 * returns every record.
 */
final class ListRecordsRequest extends ReadRequest
{
    /**
     * @param  list<string>  $fields
     * @param  array<string, array<string, string>|string>  $filter  SuiteCRM's own form: field => operator => value
     */
    public function __construct(
        public readonly string $module,
        public readonly array $fields,
        public readonly int $size,
        public readonly int $page = 1,
        public readonly array $filter = [],
        public readonly ?string $sort = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/V8/module/'.rawurlencode($this->module);
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return array_filter([
            'fields' => [$this->module => implode(',', $this->fields)],
            'page' => ['size' => $this->size, 'number' => $this->page],
            'filter' => $this->filter,
            'sort' => $this->sort,
        ]);
    }
}
