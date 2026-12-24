<?php

namespace App\Actions\Records;

use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\RecordPresenter;

/**
 * Two to five records of a module side by side: what differs, what is the same.
 */
final readonly class CompareRecords
{
    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private RecordPresenter $presenter,
    ) {}

    /**
     * @param  list<string>  $ids
     * @param  list<string>  $fieldNames  None: every field
     * @return array{records: list<array{id: string, url: string}>, differences: list<array{field: string, values: list<mixed>}>, identical_fields: list<string>}
     */
    public function handle(User $user, string $moduleName, array $ids, array $fieldNames): array
    {
        $module = $this->catalog->module($user, $moduleName);
        $fields = $this->catalog->fields($user, $module);
        $names = $fieldNames === [] ? array_keys($fields->fields()) : $fields->selection($fieldNames);
        $records = [];
        $values = [];

        foreach (array_values(array_unique($ids)) as $id) {
            $record = Record::fromResponse($this->client->send($user, new GetRecordRequest($module->name, $id)));
            $presented = $this->presenter->present($module, $fields, $record, $names);
            $records[] = ['id' => $presented['id'], 'url' => $presented['url']];
            $values[] = (array) $presented['fields'];
        }

        $differences = [];
        $identical = [];

        foreach ($names as $name) {
            $row = array_map(fn (array $record): mixed => $record[$name] ?? null, $values);

            if (count(array_unique(array_map(serialize(...), $row))) > 1) {
                $differences[] = ['field' => $name, 'values' => $row];
            } elseif ($row !== [] && $row[0] !== null) {
                $identical[] = $name;
            }
        }

        return ['records' => $records, 'differences' => $differences, 'identical_fields' => $identical];
    }
}
