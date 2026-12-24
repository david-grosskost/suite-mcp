<?php

namespace App\Actions\Writing;

use App\Actions\Modules\ListFieldValues;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\ModuleFields;

/**
 * Checks what the values point to: records the person can read, in modules
 * allowed here. Returns what the preview must warn about.
 */
final readonly class CheckReferences
{
    /** Fields that hold the identifier of a record, and its module. */
    private const array REFERENCES = [
        'account_id' => 'Accounts',
        'contact_id' => 'Contacts',
        'opportunity_id' => 'Opportunities',
        'lead_id' => 'Leads',
        'case_id' => 'Cases',
        'project_id' => 'Project',
        'campaign_id' => 'Campaigns',
    ];

    public function __construct(
        private ModuleCatalog $catalog,
        private ReadReference $read,
        private ListFieldValues $fieldValues,
    ) {}

    /**
     * @param  array<string, string>  $values
     * @param  array<string, mixed>  $before
     * @param  list<string>  $standard  Drop-down fields not to warn about
     * @return list<string>
     */
    public function handle(User $user, Module $module, ModuleFields $fields, array $values, array $before = [], array $standard = []): array
    {
        $this->checkParent($user, $values, $before);
        $warnings = [];

        foreach ($values as $name => $value) {
            if ($value === '') {
                continue;
            }

            if (isset(self::REFERENCES[$name])) {
                $this->read->handle($user, self::REFERENCES[$name], $value);
            } elseif ($name === 'assigned_user_id' && $value !== $user->suitecrm_user_id) {
                $warnings[] = $this->line('assigned_to_other');
            } elseif (! in_array($name, $standard, true) && $fields->field($name)->isList()) {
                $warnings = [...$warnings, ...$this->unknownValues($user, $module, $name, $value)];
            }
        }

        return $warnings;
    }

    /**
     * parent_type names a module as any argument would: same rules.
     *
     * @param  array<string, string>  $values
     * @param  array<string, mixed>  $before
     */
    private function checkParent(User $user, array $values, array $before): void
    {
        $type = $values['parent_type'] ?? null;
        $id = $values['parent_id'] ?? null;

        if ($type !== null && $type !== '') {
            $this->catalog->module($user, $type);
        }

        // Some modules have a parent_id without a type: their own kind.
        if ($id === null || $id === '' || ($type === null && ! array_key_exists('parent_type', $before))) {
            return;
        }

        $currentType = $before['parent_type'] ?? '';
        $type ??= is_string($currentType) ? $currentType : '';

        if ($type === '') {
            throw new ToolException('parent_type_missing');
        }

        $this->read->handle($user, $type, $id);
    }

    /**
     * SuiteCRM accepts any value in a drop-down field, and does not give those
     * it knows: one never seen may be a mistake.
     *
     * @return list<string>
     */
    private function unknownValues(User $user, Module $module, string $name, string $value): array
    {
        $known = $this->fieldValues->handle($user, $module->name, $name);
        $unknown = array_diff(explode(',', str_replace('^', '', $value)), $known);

        return $unknown === [] ? [] : [$this->line('value_never_seen', ['field' => $name])];
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        $line = __("suitecrm.warnings.{$key}", $replace);

        return is_string($line) ? $line : $key;
    }
}
