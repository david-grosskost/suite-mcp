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

#[Name('suitecrm-create-note')]
#[Title('Create a note in SuiteCRM')]
#[Description('Creates a note (minutes of a meeting, information to keep), tied to the record it is about. No file can be attached. Two calls: a preview first, then the same call with its confirmation token once the person agrees.')]
#[IsDestructive(false)]
final class CreateNoteTool extends WriteTool
{
    protected function plan(User $user, Arguments $arguments): WritePlan
    {
        return $this->create->handle($user, 'Notes', [
            'name' => $arguments->string('subject'),
            'description' => $arguments->string('text'),
            ...$this->about($user, $arguments, 'Notes')['values'],
        ]);
    }

    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'text' => ['required', 'string', 'max:50000'],
            ...$this->aboutRules(),
            ...$this->confirmationRules(),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'subject' => $schema->string()->required(),
            'text' => $schema->string()->description('Plain text.')->required(),
            ...$this->aboutArguments($schema),
            'confirmation_token' => $this->confirmationArgument($schema),
        ];
    }
}
