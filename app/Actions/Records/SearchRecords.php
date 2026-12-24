<?php

namespace App\Actions\Records;

use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\ListRecordsRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\FilterBuilder;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\RecordPresenter;

/**
 * A page of the records of a module that match every condition, or any of them.
 *
 * @phpstan-import-type PresentedRecord from RecordPresenter
 */
final readonly class SearchRecords
{
    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private RecordPresenter $presenter,
    ) {}

    /**
     * @param  list<array<array-key, mixed>>  $conditions
     * @param  list<string>  $fieldNames
     * @return array{records: list<PresentedRecord>, page: int, has_more: bool}
     */
    public function handle(
        User $user,
        string $moduleName,
        array $conditions,
        bool $any,
        array $fieldNames,
        ?string $sort,
        bool $descending,
        int $page,
        int $pageSize,
    ): array {
        $module = $this->catalog->module($user, $moduleName);
        $fields = $this->catalog->fields($user, $module);
        $names = $fields->selection($fieldNames);
        $filter = FilterBuilder::build($fields, $conditions, $any);
        $order = $sort === null
            ? ($fields->has('date_modified') ? '-date_modified' : null)
            : ($descending ? '-' : '').$fields->searchable($sort)->name;

        $request = fn (int $size, int $number): ListRecordsRequest => new ListRecordsRequest(
            $module->name, $names, $size, $number, $filter, $order,
        );
        $records = Record::listFromResponse($this->client->send($user, $request($pageSize, $page)));

        // SuiteCRM's number of pages also counts what the person cannot see:
        // the only sure way is to ask for the next record.
        $hasMore = count($records) >= $pageSize
            && Record::listFromResponse($this->client->send($user, $request(1, $page * $pageSize + 1))) !== [];

        return [
            'records' => array_map(fn (Record $record): array => $this->presenter->present($module, $fields, $record, $names), $records),
            'page' => $page,
            'has_more' => $hasMore,
        ];
    }
}
