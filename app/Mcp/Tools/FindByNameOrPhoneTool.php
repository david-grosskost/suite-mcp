<?php

namespace App\Mcp\Tools;

use App\Actions\Records\FindByNameOrPhone;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-find-by-name-or-phone')]
#[Title('Find people and companies by name or phone number')]
#[Description('Searches the accounts, contacts, leads and targets at once, by a name (or part of it) or a phone number, however it was typed. Start here to find someone, and before creating a person or a company, to avoid a duplicate. At most ten records per module, the latest changed first. By e-mail address, use suitecrm-find-by-email.')]
#[IsReadOnly]
final class FindByNameOrPhoneTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly FindByNameOrPhone $find) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->find->handle($user, $arguments->string('query'));
    }

    protected function rules(): array
    {
        return ['query' => ['required', 'string', 'min:2', 'max:100']];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('A name (Léa Martin, Martin, Atelier du Port) or a phone number (6 digits at least).')->required(),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'records' => $schema->array()->items($schema->object($this->recordSchema($schema)))->required(),
            'searched_modules' => $schema->array()->items($schema->string())->required(),
            'incomplete_modules' => $schema->array()->items($schema->string())->description('Modules with more records than those given: ask for a longer name.')->required(),
        ];
    }
}
