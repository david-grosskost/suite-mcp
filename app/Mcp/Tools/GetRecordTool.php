<?php

namespace App\Mcp\Tools;

use App\Actions\Records\GetRecord;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-get-record')]
#[Title('Read a SuiteCRM record')]
#[Description('Reads one record by its identifier: every field that is not empty, or only those asked for. Texts are cut far later than in a list.')]
#[IsReadOnly]
final class GetRecordTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly GetRecord $get) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->get->handle($user, $arguments->string('module'), $arguments->string('id'), $arguments->strings('fields'));
    }

    protected function rules(): array
    {
        return [
            'module' => ['required', 'string', self::MODULE_RULE],
            'id' => ['required', 'string', self::ID_RULE],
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
            'id' => $this->idArgument($schema),
            'fields' => $this->fieldsArgument($schema, 'every field that is not empty'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return $this->recordSchema($schema);
    }
}
