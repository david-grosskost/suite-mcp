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

#[Name('suitecrm-create-meeting')]
#[Title('Create a meeting in SuiteCRM')]
#[Description('Creates a meeting or an appointment, assigned to the person, tied to the account, contact, lead, opportunity or case it is about. Create or find that record first. Nobody receives an invitation. Two calls: a preview first, then the same call with its confirmation token once the person agrees.')]
#[IsDestructive(false)]
final class CreateMeetingTool extends WriteTool
{
    protected function plan(User $user, Arguments $arguments): WritePlan
    {
        $about = $this->about($user, $arguments, 'Meetings');
        $minutes = $arguments->integer('duration_minutes', 60);

        return $this->create->handle($user, 'Meetings', [
            'name' => $arguments->string('subject'),
            'date_start' => $arguments->string('starts_at'),
            'duration_hours' => intdiv($minutes, 60),
            'duration_minutes' => $minutes % 60,
            'status' => $arguments->text('status') ?? 'Planned',
            ...($arguments->has('location') ? ['location' => $arguments->string('location')] : []),
            ...($arguments->has('description') ? ['description' => $arguments->string('description')] : []),
            ...$about['values'],
        ], $about['links'], ['status']);
    }

    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'string'],
            'duration_minutes' => ['integer', 'min:1', 'max:1439'],
            'status' => ['in:Planned,Held'],
            'location' => ['string', 'max:255'],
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
            'subject' => $schema->string()->description('Short: 50 characters in most instances.')->required(),
            'starts_at' => $schema->string()->description('Start, e.g. 2026-01-31T14:00:00+01:00 (offset required).')->required(),
            'duration_minutes' => $schema->integer()->min(1)->max(1439)->default(60),
            'status' => $schema->string()->enum(['Planned', 'Held'])->default('Planned')->description('Held: it already took place.'),
            'location' => $schema->string(),
            'description' => $schema->string()->description('Comment or agenda.'),
            ...$this->aboutArguments($schema),
            'confirmation_token' => $this->confirmationArgument($schema),
        ];
    }
}
