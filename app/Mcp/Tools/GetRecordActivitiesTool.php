<?php

namespace App\Mcp\Tools;

use App\Actions\Records\GetRecordActivities;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use App\Support\SuiteCrm\Settings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-get-record-activities')]
#[Title('Read the activities of a record')]
#[Description('Returns the calls, meetings, tasks and notes tied to a record, past and planned, the latest first. Only those of the record itself: for an account, look at its contacts and opportunities too.')]
#[IsReadOnly]
final class GetRecordActivitiesTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly GetRecordActivities $activities, private readonly Settings $settings) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->activities->handle(
            $user,
            $arguments->string('module'),
            $arguments->string('id'),
            $arguments->integer('limit', $this->settings->pageSize),
        );
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'id' => ['required', 'string', self::ID_RULE],
            'limit' => ['integer', 'min:1', "max:{$this->settings->maxPageSize}"],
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
            'limit' => $schema->integer()->min(1)->max($this->settings->maxPageSize)->default($this->settings->pageSize),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'activities' => $schema->array()->items($schema->object([
                'date' => $schema->string()->nullable()->description('Start of a call or meeting, end of a task, creation of a note. UTC.'),
                ...$this->recordSchema($schema),
            ]))->required(),
            'has_more' => $schema->boolean()->required(),
            'unavailable' => $schema->array()->items($schema->string())->description('Kinds of activity the person may not read.')->required(),
        ];
    }
}
