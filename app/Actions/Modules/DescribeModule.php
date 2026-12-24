<?php

namespace App\Actions\Modules;

use App\Http\Integrations\SuiteCrm\Data\Field;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;

/**
 * The fields and links of a module, as the other tools expect them.
 */
final readonly class DescribeModule
{
    public function __construct(private ModuleCatalog $catalog) {}

    /**
     * @return array{module: string, label: string, fields: list<array<string, mixed>>, links: list<string>}
     */
    public function handle(User $user, string $moduleName): array
    {
        $module = $this->catalog->module($user, $moduleName);
        $fields = $this->catalog->fields($user, $module);

        return [
            'module' => $module->name,
            'label' => $module->label,
            'fields' => array_values(array_map(fn (Field $field): array => array_filter([
                'name' => $field->name,
                'type' => $field->type,
                'required' => $field->required,
                'max_length' => $field->length,
                'searchable' => $field->stored,
            ]), $fields->fields())),
            'links' => array_keys($fields->links()),
        ];
    }
}
