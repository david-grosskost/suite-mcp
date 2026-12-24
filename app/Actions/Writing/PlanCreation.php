<?php

namespace App\Actions\Writing;

use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\ToolException;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\Writing\LinkTarget;
use App\Support\Writing\WritableFields;
use App\Support\Writing\WritePlan;

/**
 * Prepares a new record, without writing anything.
 */
final readonly class PlanCreation
{
    /** SuiteCRM's calendar shows them to those who take part, not to their owner. */
    private const array ATTENDED = ['Calls', 'Meetings'];

    public function __construct(private ModuleCatalog $catalog, private CheckReferences $references) {}

    /**
     * @param  array<string, mixed>  $values
     * @param  list<LinkTarget>  $links  Made once the record exists
     * @param  list<string>  $standard  Drop-down fields given a value every SuiteCRM knows
     */
    public function handle(User $user, string $moduleName, array $values, array $links = [], array $standard = []): WritePlan
    {
        $module = $this->catalog->module($user, $moduleName);

        if (! $module->allows('edit')) {
            throw new SuiteCrmAccessDenied;
        }

        $fields = $this->catalog->fields($user, $module);
        $converted = WritableFields::convert($fields, $values);

        // Without an owner, a person limited to their own records could not read
        // again what they have just created.
        if (! isset($converted['assigned_user_id']) && $fields->has('assigned_user_id')) {
            $converted['assigned_user_id'] = $user->suitecrm_user_id;
        }

        $missing = WritableFields::missing($fields, $converted);

        if ($missing !== []) {
            throw new ToolException('fields_missing', ['fields' => implode(', ', $missing)]);
        }

        return new WritePlan(
            $module,
            $fields,
            null,
            $converted,
            $links,
            warnings: $this->references->handle($user, $module, $fields, $converted, standard: $standard),
            attended: in_array($module->name, self::ATTENDED, true)
                && ($converted['assigned_user_id'] ?? '') === $user->suitecrm_user_id,
        );
    }
}
