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

#[Name('suitecrm-create-task')]
#[Title('Create a task in SuiteCRM')]
#[Description('Creates a task to do, assigned to the person, tied to the record it is about. Two calls: a preview first, then the same call with its confirmation token once the person agrees.')]
#[IsDestructive(false)]
final class CreateTaskTool extends WriteTool
{
    protected function plan(User $user, Arguments $arguments): WritePlan
    {
        return $this->create->handle($user, 'Tasks', [
            'name' => $arguments->string('subject'),
            'status' => 'Not Started',
            'priority' => $arguments->text('priority') ?? 'Medium',
            ...($arguments->has('due_at') ? ['date_due' => $arguments->string('due_at')] : []),
            ...($arguments->has('description') ? ['description' => $arguments->string('description')] : []),
            ...$this->about($user, $arguments, 'Tasks')['values'],
        ], standard: ['status', 'priority']);
    }

    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'due_at' => ['string'],
            'priority' => ['in:High,Medium,Low'],
            'description' => ['string', 'max:20000'],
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
            'due_at' => $schema->string()->description('When it is due, e.g. 2026-01-31T18:00:00+01:00 (offset required).'),
            'priority' => $schema->string()->enum(['High', 'Medium', 'Low'])->default('Medium'),
            'description' => $schema->string(),
            ...$this->aboutArguments($schema),
            'confirmation_token' => $this->confirmationArgument($schema),
        ];
    }
}
