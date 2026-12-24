<?php

namespace App\Actions\Writing;

use App\Exceptions\RecordNotFound;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;

/**
 * Reads the record another one is about to point to: it has to exist, and the
 * person has to be allowed to see it.
 */
final readonly class ReadReference
{
    public function __construct(private ModuleCatalog $catalog, private SuiteCrmClient $client) {}

    public function handle(User $user, string $moduleName, string $id): Record
    {
        $module = $this->catalog->module($user, $moduleName);

        try {
            return Record::fromResponse($this->client->send($user, new GetRecordRequest($module->name, $id)));
        } catch (RecordNotFound) {
            throw new ToolException('reference_not_found', ['module' => $module->name]);
        }
    }

    public function module(User $user, string $name): Module
    {
        return $this->catalog->module($user, $name);
    }
}
