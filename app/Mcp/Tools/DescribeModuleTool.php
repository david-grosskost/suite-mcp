<?php

namespace App\Mcp\Tools;

use App\Actions\Modules\DescribeModule;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-describe-module')]
#[Title('Describe a SuiteCRM module')]
#[Description('Returns the fields of a module (name, type, whether it is required, whether it can be used to filter and sort) and its links to other modules. Use it before filtering, choosing fields or writing.')]
#[IsReadOnly]
final class DescribeModuleTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly DescribeModule $describe) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->describe->handle($user, $arguments->string('module'));
    }

    protected function rules(): array
    {
        return ['module' => ['required', 'string', self::MODULE_RULE]];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['module' => $this->moduleArgument($schema)];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'module' => $schema->string()->required(),
            'label' => $schema->string()->required(),
            'fields' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'type' => $schema->string(),
                'required' => $schema->boolean()->description('Absent: no.'),
                'max_length' => $schema->integer(),
                'searchable' => $schema->boolean()->description('Can filter and sort. Absent: no.'),
            ]))->required(),
            'links' => $schema->array()->items($schema->string())->description('Link names, for suitecrm-get-related-records.')->required(),
        ];
    }
}
