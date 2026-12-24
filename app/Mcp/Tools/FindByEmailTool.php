<?php

namespace App\Mcp\Tools;

use App\Actions\Records\FindByEmail;
use App\Mcp\Tools\Concerns\DescribesRecords;
use App\Models\User;
use App\Support\Arguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-find-by-email')]
#[Title('Find records by e-mail address')]
#[Description('Finds the accounts, contacts, leads and targets that have exactly this e-mail address. Use it to know who wrote or who is invited to a meeting. At most ten records per module.')]
#[IsReadOnly]
final class FindByEmailTool extends SuiteCrmTool
{
    use DescribesRecords;

    public function __construct(private readonly FindByEmail $find) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        return $this->find->handle($user, $arguments->string('email'), $arguments->text('module'));
    }

    protected function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:254', 'email'],
            'module' => ['string', self::MODULE_RULE],
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'email' => $schema->string()->description('Whole address.')->required(),
            'module' => $schema->string()->description('Only this module. Default: Accounts, Contacts, Leads and Prospects.'),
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
        ];
    }
}
