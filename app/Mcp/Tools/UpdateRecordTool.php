<?php

namespace App\Mcp\Tools;

use App\Actions\Writing\ExecuteWrite;
use App\Actions\Writing\PlanCreation;
use App\Actions\Writing\PlanUpdate;
use App\Actions\Writing\ReadReference;
use App\Models\User;
use App\Support\Arguments;
use App\Support\SuiteCrm\Settings;
use App\Support\Writing\Confirmations;
use App\Support\Writing\WritePlan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('suitecrm-update-record')]
#[Title('Update a SuiteCRM record')]
#[Description('Changes some fields of one record; the others stay as they are. The preview shows each value before and after. Refused if the record changed in the meantime. Two calls: a preview first, then the same call with its confirmation token once the person agrees.')]
#[IsDestructive]
final class UpdateRecordTool extends WriteTool
{
    public function __construct(
        Settings $settings,
        Confirmations $confirmations,
        ExecuteWrite $execute,
        PlanCreation $create,
        ReadReference $read,
        private readonly PlanUpdate $update,
    ) {
        parent::__construct($settings, $confirmations, $execute, $create, $read);
    }

    protected function plan(User $user, Arguments $arguments): WritePlan
    {
        return $this->update->handle($user, $arguments->string('module'), $arguments->string('id'), $arguments->map('fields'), $arguments->map('append'));
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'id' => ['required', 'string', self::ID_RULE],
            'fields' => ['required_without:append', 'array', 'max:50'],
            'append' => ['array', 'max:10'],
            ...$this->confirmationRules(),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'module' => $this->moduleArgument($schema),
            'id' => $this->idArgument($schema),
            'fields' => $schema->object()->description('Values by field name, as given by suitecrm-describe-module. Date 2026-01-31; time 2026-01-31T14:00:00+01:00 (offset required); true or false; a list of texts for a multienum. A linked record by its _id field (account_id, contact_id, or parent_type with parent_id). An empty text clears a field.'),
            'append' => $schema->object()->description('Texts to add at the end of long text fields (description), by field name: what they hold is kept. Always prefer it to "fields" to add to a text, which may have been cut when read.'),
            'confirmation_token' => $this->confirmationArgument($schema),
        ];
    }
}
