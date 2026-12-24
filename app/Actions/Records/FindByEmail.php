<?php

namespace App\Actions\Records;

use App\Exceptions\RecordNotFound;
use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListRecordsRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\RecordPresenter;

/**
 * The records that have an e-mail address. For such a search, SuiteCRM forgets
 * the "owner" and "group" restrictions: each record found is read again by its
 * identifier, which checks every right, and those refused are left out.
 *
 * @phpstan-import-type PresentedRecord from RecordPresenter
 */
final readonly class FindByEmail
{
    public const array MODULES = ['Accounts', 'Contacts', 'Leads', 'Prospects'];

    private const int LIMIT = 10;

    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private RecordPresenter $presenter,
    ) {}

    /**
     * @return array{records: list<PresentedRecord>, searched_modules: list<string>}
     */
    public function handle(User $user, string $email, ?string $moduleName): array
    {
        $modules = $moduleName === null
            ? array_values(array_intersect_key($this->catalog->all($user), array_flip(self::MODULES)))
            : [$this->catalog->module($user, $moduleName)];
        $records = [];
        $searched = [];

        foreach ($modules as $module) {
            if (! $this->catalog->fields($user, $module)->has('email1')) {
                if ($moduleName !== null) {
                    throw new ToolException('no_email', ['module' => $module->name]);
                }

                continue;
            }

            try {
                $records = [...$records, ...$this->find($user, $module, $email)];
                $searched[] = $module->name;
            } catch (SuiteCrmAccessDenied $exception) {
                if ($moduleName !== null) {
                    throw $exception;
                }
            }
        }

        return ['records' => $records, 'searched_modules' => $searched];
    }

    /**
     * @return list<PresentedRecord>
     */
    private function find(User $user, Module $module, string $email): array
    {
        $fields = $this->catalog->fields($user, $module);
        $found = Record::listFromResponse($this->client->send($user, new ListRecordsRequest(
            $module->name, ['id'], self::LIMIT, filter: ['email1' => ['eq' => $email]],
        )));
        $records = [];

        foreach (array_unique(array_column($found, 'id')) as $id) {
            try {
                $record = Record::fromResponse($this->client->send($user, new GetRecordRequest($module->name, $id)));
            } catch (SuiteCrmAccessDenied|RecordNotFound) {
                continue;
            }

            $records[] = $this->presenter->present($module, $fields, $record, $fields->selection([]));
        }

        return $records;
    }
}
