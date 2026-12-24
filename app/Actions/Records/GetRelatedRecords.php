<?php

namespace App\Actions\Records;

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRelatedRecordsRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\Json;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\RecordPresenter;

/**
 * A page of the records tied to another one by a link of its module.
 *
 * @phpstan-import-type PresentedRecord from RecordPresenter
 */
final readonly class GetRelatedRecords
{
    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private RecordPresenter $presenter,
    ) {}

    /**
     * @param  list<string>  $fieldNames
     * @return array{records: list<PresentedRecord>, page: int, has_more: bool}
     */
    public function handle(User $user, string $moduleName, string $id, string $linkName, array $fieldNames, int $page, int $pageSize): array
    {
        $module = $this->catalog->module($user, $moduleName);
        $link = $this->catalog->fields($user, $module)->link($linkName);

        $document = $this->client->send($user, new GetRelatedRecordsRequest($module->name, $id, $link->name, $pageSize, $page));
        $records = [];

        foreach (Record::listFromResponse($document) as $record) {
            // Only the answer tells which module a link leads to.
            $target = $this->catalog->moduleOfType($user, $record->type)
                ?? throw new ToolException('link_refused', ['link' => $link->name]);
            $fields = $this->catalog->fields($user, $target);
            $records[] = $this->presenter->present($target, $fields, $record, $fields->selection($fieldNames));
        }

        return [
            'records' => $records,
            'page' => $page,
            // From SuiteCRM's own count, which ignores the person's rights: the
            // next page may be empty, never the other way round.
            'has_more' => Json::integer($document, 'meta.total-pages') > $page,
        ];
    }
}
