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

#[Name('suitecrm-log-call')]
#[Title('Log a call in SuiteCRM')]
#[Description('Records a call that took place, tied to the account, contact, lead, opportunity or case it is about. Two calls: a preview first, then the same call with its confirmation token once the person agrees.')]
#[IsDestructive(false)]
final class LogCallTool extends WriteTool
{
    protected function plan(User $user, Arguments $arguments): WritePlan
    {
        $about = $this->about($user, $arguments, 'Calls');
        $minutes = $arguments->integer('duration_minutes', 15);

        return $this->create->handle($user, 'Calls', [
            'name' => $arguments->string('subject'),
            'date_start' => $arguments->string('started_at'),
            'duration_hours' => intdiv($minutes, 60),
            'duration_minutes' => $minutes % 60,
            'status' => 'Held',
            'direction' => $arguments->string('direction'),
            'description' => $arguments->string('summary'),
            ...$about['values'],
        ], $about['links'], ['status', 'direction']);
    }

    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'started_at' => ['required', 'string'],
            'duration_minutes' => ['integer', 'min:1', 'max:1439'],
            'direction' => ['required', 'in:Inbound,Outbound'],
            'summary' => ['string', 'max:20000'],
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
            'started_at' => $schema->string()->description('Start, e.g. 2026-01-31T14:00:00+01:00 (offset required).')->required(),
            'duration_minutes' => $schema->integer()->min(1)->max(1439)->default(15),
            'direction' => $schema->string()->enum(['Inbound', 'Outbound'])->description('Inbound: they called.')->required(),
            'summary' => $schema->string()->description('What was said.'),
            ...$this->aboutArguments($schema),
            'confirmation_token' => $this->confirmationArgument($schema),
        ];
    }
}
