<?php

namespace App\Actions\Writing;

use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\FieldValue;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\Writing\WritableFields;
use App\Support\Writing\WritePlan;

/**
 * Prepares the change of a record, from what it holds now.
 */
final readonly class PlanUpdate
{
    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private CheckReferences $references,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     */
    public function handle(User $user, string $moduleName, string $id, array $values): WritePlan
    {
        $module = $this->catalog->module($user, $moduleName);

        if (! $module->allows('edit')) {
            throw new SuiteCrmAccessDenied;
        }

        $fields = $this->catalog->fields($user, $module);
        $converted = WritableFields::convert($fields, $values);
        $record = Record::fromResponse($this->client->send($user, new GetRecordRequest($module->name, $id)));
        $changes = array_filter(
            $converted,
            fn (string $value, string $name): bool => ! FieldValue::same($fields->field($name), $value, $record->attributes[$name] ?? null),
            ARRAY_FILTER_USE_BOTH,
        );

        if ($changes === []) {
            throw new ToolException('nothing_to_change');
        }

        return new WritePlan(
            $module,
            $fields,
            $record->id,
            $changes,
            before: $record->attributes,
            warnings: $this->references->handle($user, $module, $fields, $changes, $record->attributes),
        );
    }
}
