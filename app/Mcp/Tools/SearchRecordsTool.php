<?php

namespace App\Mcp\Tools;

use App\Actions\Records\SearchRecords;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use App\Support\SuiteCrm\FilterBuilder;
use App\Support\SuiteCrm\Settings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-search-records')]
#[Title('Search SuiteCRM records')]
#[Description('Searches the records of one module by their fields, a page at a time. Conditions are combined with "all" or "any", never nested; only one condition of each operator per field. To filter on a linked record, use its id field (e.g. assigned_user_id) when it is searchable, or suitecrm-get-related-records. For an e-mail address, use suitecrm-find-by-email.')]
#[IsReadOnly]
final class SearchRecordsTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly SearchRecords $search, private readonly Settings $settings) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->search->handle(
            $user,
            $arguments->string('module'),
            $arguments->rows('filters'),
            $arguments->text('match') === 'any',
            $arguments->strings('fields'),
            $arguments->text('sort'),
            $arguments->text('direction') === 'desc',
            $arguments->integer('page', 1),
            $arguments->integer('page_size', $this->settings->pageSize),
        );
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'filters' => ['array', 'list', 'max:10'],
            'filters.*' => ['array:field,operator,value'],
            'filters.*.field' => ['required', 'string', self::NAME_RULE],
            'filters.*.operator' => ['required', Rule::in(array_keys(FilterBuilder::OPERATORS))],
            'filters.*.value' => ['required'],
            'match' => ['in:all,any'],
            'fields' => ['array', 'list', 'max:50'],
            'fields.*' => ['string', self::NAME_RULE],
            'sort' => ['string', self::NAME_RULE],
            'direction' => ['in:asc,desc'],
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
            'filters' => $schema->array()->max(10)->items($schema->object([
                'field' => $schema->string()->description('Name of a searchable field.')->required(),
                'operator' => $schema->string()->enum(array_keys(FilterBuilder::OPERATORS))->required(),
                'value' => $schema->string()->description('Text, number, true or false; date 2026-01-31; time 2026-01-31T14:00:00+01:00 (offset required; a date alone means midnight UTC).')->required(),
            ]))->description('Conditions. None: the latest records.'),
            'match' => $schema->string()->enum(['all', 'any'])->default('all')->description('Whether every condition must be met, or only one.'),
            'fields' => $this->fieldsArgument($schema, 'the main ones'),
            'sort' => $schema->string()->description('Searchable field to sort by. Default: last change, the latest first.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->default('asc')->description('Used with sort.'),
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
