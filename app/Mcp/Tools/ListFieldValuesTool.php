<?php

namespace App\Mcp\Tools;

use App\Actions\Modules\ListFieldValues;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-list-field-values')]
#[Title('List the values of a drop-down field')]
#[Description('Returns the values in use of a drop-down field (types enum, multienum, dynamicenum, radioenum), the most used first. They are the internal values, those to filter with and to write. They come from the 200 latest records the person can see: a value not used recently is missing.')]
#[IsReadOnly]
final class ListFieldValuesTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly ListFieldValues $values) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return [
            'values' => $this->values->handle($user, $arguments->string('module'), $arguments->string('field')),
            'note' => __('suitecrm.notes.field_values'),
        ];
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'field' => ['required', 'string', self::NAME_RULE],
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'module' => $this->moduleArgument($schema),
            'field' => $schema->string()->description('Name of the drop-down field (e.g. sales_stage).')->required(),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'values' => $schema->array()->items($schema->string())->required(),
            'note' => $schema->string()->required(),
        ];
    }
}
