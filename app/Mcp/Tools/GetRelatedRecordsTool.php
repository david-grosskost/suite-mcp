<?php

namespace App\Mcp\Tools;

use App\Actions\Records\GetRelatedRecords;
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

#[Name('suitecrm-get-related-records')]
#[Title('Read the records linked to another one')]
#[Description('Lists the records tied to one record by a link: the contacts or opportunities of an account, the quotes of an opportunity... Link names come from suitecrm-describe-module. For calls, meetings, tasks and notes, prefer suitecrm-get-record-activities. A page may hold fewer records than asked, and the last one may be empty.')]
#[IsReadOnly]
final class GetRelatedRecordsTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly GetRelatedRecords $related, private readonly Settings $settings) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->related->handle(
            $user,
            $arguments->string('module'),
            $arguments->string('id'),
            $arguments->string('link'),
            $arguments->strings('fields'),
            $arguments->integer('page', 1),
            $arguments->integer('page_size', $this->settings->pageSize),
        );
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'id' => ['required', 'string', self::ID_RULE],
            'link' => ['required', 'string', self::NAME_RULE],
            'fields' => ['array', 'list', 'max:50'],
            'fields.*' => ['string', self::NAME_RULE],
            'page' => ['integer', 'min:1', 'max:1000'],
            'page_size' => ['integer', 'min:1', "max:{$this->settings->maxPageSize}"],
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
            'link' => $schema->string()->description('Name of the link (e.g. contacts).')->required(),
            'fields' => $this->fieldsArgument($schema, 'the main ones'),
            'page' => $schema->integer()->min(1)->default(1),
            'page_size' => $schema->integer()->min(1)->max($this->settings->maxPageSize)->default($this->settings->pageSize),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return $this->pageSchema($schema);
    }
}
