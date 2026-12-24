<?php

namespace App\Support\SuiteCrm;

use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Http\Integrations\SuiteCrm\Data\Record;
use Illuminate\Support\Str;
use stdClass;

/**
 * What goes out of a record: known fields only, readable, long texts cut.
 *
 * @phpstan-type PresentedRecord array{module: string, id: string, url: string, fields: array<string, mixed>|stdClass, truncated_fields?: list<string>}
 */
final readonly class RecordPresenter
{
    public function __construct(private Settings $settings) {}

    /**
     * @param  list<string>|null  $names  Null: every field that is not empty
     * @return PresentedRecord
     */
    public function present(Module $module, ModuleFields $fields, Record $record, ?array $names = null, bool $single = false): array
    {
        $limit = $single ? $this->settings->maxTextLengthSingle : $this->settings->maxTextLength;
        $values = [];
        $truncated = [];

        foreach ($names ?? array_keys($fields->fields()) as $name) {
            if (! array_key_exists($name, $record->attributes) || $name === 'id') {
                continue;
            }

            $value = FieldValue::read($fields->field($name), $record->attributes[$name]);

            if ($value === null && $names === null) {
                continue;
            }

            if (is_string($value) && mb_strlen($value) > $limit) {
                $value = Str::limit($value, $limit, '…');
                $truncated[] = $name;
            }

            $values[$name] = $value;
        }

        return [
            'module' => $module->name,
            'id' => $record->id,
            'url' => $this->url($module, $record->id),
            // An empty list would not be the object announced.
            'fields' => $values === [] ? new stdClass : $values,
            ...($truncated === [] ? [] : ['truncated_fields' => $truncated]),
        ];
    }

    /**
     * SuiteCRM sends this address on to its own page of the record.
     */
    public function url(Module $module, string $id): string
    {
        return $this->settings->url.'/index.php?'.http_build_query([
            'module' => $module->name,
            'action' => 'DetailView',
            'record' => $id,
        ]);
    }
}
