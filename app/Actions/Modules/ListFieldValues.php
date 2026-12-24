<?php

namespace App\Actions\Modules;

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\ListRecordsRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\Json;
use App\Support\SuiteCrm\FieldValue;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\Settings;
use Illuminate\Support\Facades\Cache;

/**
 * The values of a drop-down field. SuiteCRM's API does not give them: they are
 * those seen in the latest records the person can read.
 */
final readonly class ListFieldValues
{
    private const int RECORDS = 200;

    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private Settings $settings,
    ) {}

    /**
     * @return list<string> The most used first
     */
    public function handle(User $user, string $moduleName, string $fieldName): array
    {
        $module = $this->catalog->module($user, $moduleName);
        $field = $this->catalog->fields($user, $module)->field($fieldName);

        if (! $field->isList()) {
            throw new ToolException('not_a_list', ['field' => $field->name]);
        }

        $values = Cache::remember(
            "suitecrm:{$user->id}:values:{$module->name}:{$field->name}",
            $this->settings->metadataTtl,
            function () use ($user, $module, $field): array {
                $records = Record::listFromResponse($this->client->send($user, new ListRecordsRequest(
                    $module->name, [$field->name], self::RECORDS, sort: '-date_modified',
                )));
                $seen = [];

                foreach ($records as $record) {
                    foreach ((array) FieldValue::read($field, $record->attributes[$field->name] ?? null) as $value) {
                        $seen[(string) $value] = ($seen[(string) $value] ?? 0) + 1;
                    }
                }
                arsort($seen);

                return array_map(strval(...), array_keys($seen));
            },
        );

        return array_values(array_filter(Json::array($values), is_string(...)));
    }
}
