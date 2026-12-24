<?php

namespace App\Mcp\Tools;

use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Models\User;
use App\Support\Arguments;
use App\Support\SuiteCrm\ModuleCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-list-modules')]
#[Title('List SuiteCRM modules')]
#[Description('Lists the modules the person can use, with their label and the actions their roles allow. Start here to know the exact module names. A role may still limit an action to their own records.')]
#[IsReadOnly]
final class ListModulesTool extends SuiteCrmTool
{
    public function __construct(private readonly ModuleCatalog $catalog) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return ['modules' => array_values(array_map(fn (Module $module): array => [
            'name' => $module->name,
            'label' => $module->label,
            'can_list' => $module->allows('list'),
            'can_view' => $module->allows('view'),
            'can_edit' => $module->allows('edit'),
        ], $this->catalog->all($user)))];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return ['modules' => $schema->array()->items($schema->object([
            'name' => $schema->string()->required(),
            'label' => $schema->string()->required(),
            'can_list' => $schema->boolean()->required(),
            'can_view' => $schema->boolean()->required(),
            'can_edit' => $schema->boolean()->required(),
        ]))->required()];
    }
}
