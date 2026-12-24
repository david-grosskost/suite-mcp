<?php

namespace App\Actions\Writing;

use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRelatedRecordsRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\Writing\LinkTarget;
use App\Support\Writing\WritePlan;

/**
 * Prepares a link between two records the person can both read.
 */
final readonly class PlanLink
{
    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private ReadReference $read,
    ) {}

    public function handle(User $user, string $moduleName, string $id, string $linkName, string $relatedModuleName, string $relatedId): WritePlan
    {
        $module = $this->catalog->module($user, $moduleName);
        $relatedModule = $this->catalog->module($user, $relatedModuleName);

        if (! $module->allows('edit')) {
            throw new SuiteCrmAccessDenied;
        }

        $fields = $this->catalog->fields($user, $module);
        $link = $fields->link($linkName);
        $record = $this->read->handle($user, $module->name, $id);

        if (! $this->leadsTo($user, $module, $record, $link->name, $relatedModule)) {
            throw new ToolException('link_mismatch', ['link' => $link->name, 'module' => $relatedModule->name]);
        }

        $related = $this->read->handle($user, $relatedModule->name, $relatedId);

        return new WritePlan($module, $fields, $record->id, [], [
            LinkTarget::to($link->name, $relatedModule, $related),
        ]);
    }

    /**
     * SuiteCRM would write a link to the wrong kind of record without a word.
     * It names the module of most links in the record; for the others, a record
     * already linked tells, or else the name of the link.
     */
    private function leadsTo(User $user, Module $module, Record $record, string $link, Module $target): bool
    {
        $known = array_search($link, $record->links, true);

        if (is_string($known)) {
            return $known === $target->name;
        }

        $linked = Record::listFromResponse($this->client->send($user, new GetRelatedRecordsRequest($module->name, $record->id, $link, 1)));

        return $linked !== []
            ? $this->catalog->moduleOfType($user, $linked[0]->type)?->name === $target->name
            : strtolower($target->name) === $link;
    }
}
