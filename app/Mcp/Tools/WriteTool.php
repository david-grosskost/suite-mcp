<?php

namespace App\Mcp\Tools;

use App\Actions\Writing\ExecuteWrite;
use App\Actions\Writing\PlanCreation;
use App\Actions\Writing\ReadReference;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use App\Support\SuiteCrm\FieldValue;
use App\Support\SuiteCrm\Settings;
use App\Support\Writing\Confirmations;
use App\Support\Writing\LinkTarget;
use App\Support\Writing\WritePlan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\StringType;
use Illuminate\JsonSchema\Types\Type;

/**
 * A writing, always in two calls: the first one returns a preview and a token,
 * the second one, the same with the token, writes. Absent unless the
 * deployment allows writing.
 */
abstract class WriteTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(
        protected readonly Settings $settings,
        protected readonly Confirmations $confirmations,
        protected readonly ExecuteWrite $execute,
        protected readonly PlanCreation $create,
        protected readonly ReadReference $read,
    ) {}

    public function shouldRegister(): bool
    {
        return $this->settings->writesEnabled;
    }

    /**
     * Checks everything and reads what has to be, without writing.
     */
    abstract protected function plan(User $user, Arguments $arguments): WritePlan;

    protected function answer(User $user, Arguments $arguments): array
    {
        if (! $this->settings->writesEnabled) {
            throw new ToolException('writes_disabled');
        }

        $plan = $this->plan($user, $arguments);
        $token = $arguments->text('confirmation_token');

        if ($token === null) {
            return $this->preview($user, $plan);
        }

        $this->confirmations->redeem($user, $plan, $token);

        return ['status' => 'written', ...$this->execute->handle($user, $plan)];
    }

    /**
     * @return array<string, mixed>
     */
    private function preview(User $user, WritePlan $plan): array
    {
        $changes = [];

        foreach ($plan->values as $name => $value) {
            $field = $plan->fields->field($name);
            $changes[] = [
                'field' => $name,
                ...($plan->id === null ? [] : ['before' => FieldValue::read($field, $plan->before[$name] ?? null)]),
                'after' => FieldValue::read($field, htmlspecialchars($value, ENT_QUOTES | ENT_HTML5)),
            ];
        }

        return [
            'status' => 'preview',
            'module' => $plan->module->name,
            ...($plan->id === null ? [] : ['id' => $plan->id, 'url' => $this->settings->recordUrl($plan->module->name, $plan->id)]),
            'changes' => $changes,
            'link_to' => array_map(fn (LinkTarget $link): array => [
                'link' => $link->link,
                'module' => $link->module->name,
                'id' => $link->id,
                'name' => $link->name,
            ], $plan->links),
            'warnings' => $plan->warnings,
            'confirmation_token' => $this->confirmations->issue($user, $plan),
            'next_step' => __('suitecrm.notes.preview', ['minutes' => Confirmations::MINUTES]),
        ];
    }

    /**
     * The values and links that tie an activity to the record it is about.
     *
     * @return array{values: array<string, string>, links: list<LinkTarget>}
     */
    protected function about(User $user, Arguments $arguments, string $activity): array
    {
        $moduleName = $arguments->text('related_module');
        $id = $arguments->text('related_id');

        if ($moduleName === null || $id === null) {
            return ['values' => [], 'links' => []];
        }

        $record = $this->read->handle($user, $moduleName, $id);

        return $this->tie($activity, $moduleName, $record, $user);
    }

    /**
     * SuiteCRM shows an activity on a person's record only if it is also tied
     * to them by their own field or link, on top of "parent".
     *
     * @return array{values: array<string, string>, links: list<LinkTarget>}
     */
    private function tie(string $activity, string $moduleName, Record $record, User $user): array
    {
        $byLink = in_array($activity, ['Calls', 'Meetings'], true) && in_array($moduleName, ['Contacts', 'Leads'], true);

        return [
            'values' => [
                'parent_type' => $moduleName,
                'parent_id' => $record->id,
                ...(! in_array($activity, ['Calls', 'Meetings'], true) && $moduleName === 'Contacts' ? ['contact_id' => $record->id] : []),
            ],
            'links' => $byLink ? [LinkTarget::to(strtolower($moduleName), $this->read->module($user, $moduleName), $record)] : [],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function confirmationRules(): array
    {
        return ['confirmation_token' => ['string', 'max:100']];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function aboutRules(): array
    {
        return [
            'related_module' => ['required_with:related_id', 'string', self::MODULE_RULE],
            'related_id' => ['required_with:related_module', 'string', self::ID_RULE],
        ];
    }

    protected function confirmationArgument(JsonSchema $schema): StringType
    {
        return $schema->string()->description('Leave out at first: the answer is a preview with a token. Show it to the person; once they agree, make the same call again with this token. Valid once, ten minutes, for exactly the same content.');
    }

    /**
     * @return array<string, Type>
     */
    protected function aboutArguments(JsonSchema $schema): array
    {
        return [
            'related_module' => $schema->string()->description('Module of the record it is about (e.g. Accounts, Contacts, Opportunities).'),
            'related_id' => $schema->string()->description('Identifier of that record.'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(['preview', 'written'])->description('preview: nothing is written yet.')->required(),
            'module' => $schema->string()->required(),
            'id' => $schema->string(),
            'url' => $schema->string(),
            'changes' => $schema->array()->items($schema->object())->description('Preview: field, before (update only), after.'),
            'link_to' => $schema->array()->items($schema->object())->description('Preview: records that will be linked.'),
            'warnings' => $schema->array()->items($schema->string())->description('Preview: to tell the person.'),
            'confirmation_token' => $schema->string(),
            'next_step' => $schema->string(),
            'links' => $schema->array()->items($schema->string())->description('Written: links made.'),
            'failed_links' => $schema->array()->items($schema->string())->description('Written: links SuiteCRM refused. The record exists: do not create it again.'),
            'in_calendar' => $schema->boolean()->description('Written, call or meeting: whether the calendar of the person shows it. If false, tell them calendar_note.'),
            'calendar_note' => $schema->string(),
            'verified' => $schema->boolean()->description('Written: whether the record could be read again.'),
            'not_kept' => $schema->array()->items($schema->object())->description('Written: fields SuiteCRM did not keep as asked, with their value now.'),
        ];
    }
}
