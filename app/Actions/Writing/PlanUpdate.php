<?php

namespace App\Actions\Writing;

use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Field;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\FieldValue;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\ModuleFields;
use App\Support\SuiteCrm\Settings;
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
        private Settings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $additions  Texts to add at the end of what the fields hold
     */
    public function handle(User $user, string $moduleName, string $id, array $values, array $additions = []): WritePlan
    {
        $module = $this->catalog->module($user, $moduleName);

        if (! $module->allows('edit')) {
            throw new SuiteCrmAccessDenied;
        }

        $fields = $this->catalog->fields($user, $module);
        $record = Record::fromResponse($this->client->send($user, new GetRecordRequest($module->name, $id)));
        $converted = WritableFields::convert($fields, [...$values, ...$this->extended($fields, $record, $values, $additions)]);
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
            warnings: [
                ...$this->references->handle($user, $module, $fields, $changes, $record->attributes),
                ...$this->lostTexts($fields, $record, $changes),
            ],
        );
    }

    /**
     * What the fields hold now, followed by what is added.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $additions
     * @return array<string, string>
     */
    private function extended(ModuleFields $fields, Record $record, array $values, array $additions): array
    {
        $extended = [];

        foreach ($additions as $name => $addition) {
            $field = $fields->field($name);

            if (! $field->isText() || array_key_exists($name, $values) || ! is_string($addition) || trim($addition) === '') {
                throw new ToolException('cannot_append', ['field' => $name]);
            }

            $current = $this->text($field, $record);
            $extended[$name] = $current === '' ? $addition : "{$current}\n{$addition}";
        }

        return $extended;
    }

    /**
     * Long texts are cut when they are read: the model may be about to replace
     * one it has only seen the beginning of.
     *
     * @param  array<string, string>  $changes
     * @return list<string>
     */
    private function lostTexts(ModuleFields $fields, Record $record, array $changes): array
    {
        $warnings = [];

        foreach ($changes as $name => $value) {
            $field = $fields->field($name);
            $current = $this->text($field, $record);

            if ($field->isText() && mb_strlen($current) > $this->settings->maxTextLength && ! str_starts_with($value, $current)) {
                $warning = __('suitecrm.warnings.long_text_replaced', [
                    'field' => $name, 'before' => mb_strlen($current), 'after' => mb_strlen($value),
                ]);
                $warnings[] = is_string($warning) ? $warning : $name;
            }
        }

        return $warnings;
    }

    private function text(Field $field, Record $record): string
    {
        $value = FieldValue::read($field, $record->attributes[$field->name] ?? null);

        return is_scalar($value) ? (string) $value : '';
    }
}
