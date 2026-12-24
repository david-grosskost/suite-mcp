<?php

namespace App\Mcp\Tools;

use App\Http\Integrations\SuiteCrm\Data\Identity;
use App\Http\Integrations\SuiteCrm\Requests\CurrentUserRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\Arguments;
use App\Support\SuiteCrm\Settings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('suitecrm-whoami')]
#[Title('Who am I in SuiteCRM')]
#[Description('Returns the SuiteCRM person this connection acts for, the address of the instance, and whether this connector may write. Use it for "my" records: the id is the value to filter assigned_user_id with.')]
#[IsReadOnly]
final class WhoAmITool extends SuiteCrmTool
{
    public function __construct(private readonly SuiteCrmClient $client, private readonly Settings $settings) {}

    protected function answer(User $user, Arguments $arguments): array
    {
        $identity = Identity::fromResponse($this->client->send($user, new CurrentUserRequest));

        return [
            'id' => $identity->id,
            'user_name' => $identity->userName,
            'name' => $identity->name,
            'email' => $identity->email,
            'suitecrm_url' => $this->settings->url,
            'writes_enabled' => $this->settings->writesEnabled,
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'user_name' => $schema->string()->required(),
            'name' => $schema->string()->required(),
            'email' => $schema->string()->nullable(),
            'suitecrm_url' => $schema->string()->required(),
            'writes_enabled' => $schema->boolean()->required(),
        ];
    }
}
