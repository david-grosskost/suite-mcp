<?php

namespace App\Mcp\Tools;

use App\Actions\Writing\ExecuteWrite;
use App\Actions\Writing\PlanCreation;
use App\Actions\Writing\PlanLink;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('suitecrm-link-records')]
#[Title('Link two SuiteCRM records')]
#[Description('Ties two existing records together by a link of the first one, e.g. a contact to an opportunity. A link that holds only one record (the account of a contact) replaces the former one. Links cannot be removed by this connector. Two calls: a preview first, then the same call with its confirmation token once the person agrees.')]
#[IsDestructive]
#[IsIdempotent]
final class LinkRecordsTool extends WriteTool
{
    public function __construct(
        Settings $settings,
        Confirmations $confirmations,
        ExecuteWrite $execute,
        PlanCreation $create,
        ReadReference $read,
        private readonly PlanLink $link,
    ) {
        parent::__construct($settings, $confirmations, $execute, $create, $read);
    }

    protected function plan(User $user, Arguments $arguments): WritePlan
    {
        return $this->link->handle(
            $user,
            $arguments->string('module'),
            $arguments->string('id'),
            $arguments->string('link'),
            $arguments->string('related_module'),
            $arguments->string('related_id'),
        );
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'id' => ['required', 'string', self::ID_RULE],
            'link' => ['required', 'string', self::NAME_RULE],
            'related_module' => ['required', 'string', self::MODULE_RULE],
            'related_id' => ['required', 'string', self::ID_RULE],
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
            'link' => $schema->string()->description('Name of the link, as given by suitecrm-describe-module (e.g. contacts).')->required(),
            'related_module' => $schema->string()->description('Module of the other record (e.g. Contacts).')->required(),
            'related_id' => $schema->string()->description('Identifier of the other record.')->required(),
            'confirmation_token' => $this->confirmationArgument($schema),
        ];
    }
}
