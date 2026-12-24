<?php

namespace App\Mcp\Tools;

use App\Actions\Records\CompareRecords;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-compare-records')]
#[Title('Compare SuiteCRM records')]
#[Description('Compares two to five records of the same module, field by field: what differs and what is the same. Useful to spot duplicates. This connector cannot merge nor delete them.')]
#[IsReadOnly]
final class CompareRecordsTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly CompareRecords $compare) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->compare->handle($user, $arguments->string('module'), $arguments->strings('ids'), $arguments->strings('fields'));
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'ids' => ['required', 'array', 'list', 'min:2', 'max:5'],
            'ids.*' => ['string', 'distinct', self::ID_RULE],
            'fields' => ['array', 'list', 'max:100'],
            'fields.*' => ['string', self::NAME_RULE],
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'module' => $this->moduleArgument($schema),
            'ids' => $schema->array()->items($schema->string())->min(2)->max(5)->description('Identifiers of the records.')->required(),
            'fields' => $this->fieldsArgument($schema, 'every field'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'records' => $schema->array()->items($schema->object([
                'id' => $schema->string()->required(),
                'url' => $schema->string()->required(),
            ]))->required(),
            'differences' => $schema->array()->items($schema->object([
                'field' => $schema->string()->required(),
                'values' => $schema->array()->description('One value per record, in the order of "records".')->required(),
            ]))->required(),
            'identical_fields' => $schema->array()->items($schema->string())->description('Fields with the same value everywhere.')->required(),
        ];
    }
}
