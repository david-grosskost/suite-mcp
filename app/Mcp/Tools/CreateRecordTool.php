<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Support\Arguments;
use App\Support\Writing\WritePlan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('suitecrm-create-record')]
#[Title('Create a SuiteCRM record')]
#[Description('Creates one record in a module. Search first whether it already exists (suitecrm-find-by-name-or-phone). For a call, a meeting, a task or a note, use the dedicated tools. Two calls: a preview first, then the same call with its confirmation token once the person agrees.')]
#[IsDestructive(false)]
final class CreateRecordTool extends WriteTool
{
    protected function plan(User $user, Arguments $arguments): WritePlan
    {
        return $this->create->handle($user, $arguments->string('module'), $arguments->map('fields'));
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'fields' => ['required', 'array', 'max:50'],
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
            'fields' => $schema->object()->description('Values by field name, as given by suitecrm-describe-module. Date 2026-01-31; time 2026-01-31T14:00:00+01:00 (offset required); true or false; a list of texts for a multienum. A linked record by its _id field (account_id, contact_id, or parent_type with parent_id). Assigned to the person unless assigned_user_id says otherwise.')->required(),
            'confirmation_token' => $this->confirmationArgument($schema),
        ];
    }
}
