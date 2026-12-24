<?php

namespace App\Actions\Records;

use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\RecordPresenter;

/**
 * One record, by its identifier.
 *
 * @phpstan-import-type PresentedRecord from RecordPresenter
 */
final readonly class GetRecord
{
    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private RecordPresenter $presenter,
    ) {}

    /**
     * @param  list<string>  $fieldNames  None: every field that is not empty
     * @return PresentedRecord
     */
    public function handle(User $user, string $moduleName, string $id, array $fieldNames = []): array
    {
        $module = $this->catalog->module($user, $moduleName);
        $fields = $this->catalog->fields($user, $module);
        $names = $fieldNames === [] ? null : $fields->selection($fieldNames);
        $record = Record::fromResponse($this->client->send($user, new GetRecordRequest($module->name, $id)));

        return $this->presenter->present($module, $fields, $record, $names, single: true);
    }
}
