<?php

namespace App\Actions\Writing;

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\CreateRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\LinkRecordsRequest;
use App\Http\Integrations\SuiteCrm\Requests\UpdateRecordRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\SuiteCrm\FieldValue;
use App\Support\SuiteCrm\Settings;
use App\Support\Writing\LinkTarget;
use App\Support\Writing\WritePlan;

/**
 * Writes what was previewed, then reads it again: SuiteCRM says yes even when
 * it did not keep a value. Once the record is written, nothing that fails after
 * may look like a failure of the whole: it would be written again.
 */
final readonly class ExecuteWrite
{
    public function __construct(private SuiteCrmClient $client, private Settings $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, WritePlan $plan): array
    {
        $id = $this->write($user, $plan);
        $failedLinks = [];

        foreach ($plan->links as $link) {
            try {
                $this->client->send($user, new LinkRecordsRequest($plan->module->name, $id, $link->link, $link->module->name, $link->id));
            } catch (ToolException $exception) {
                if ($plan->values === []) {
                    throw $exception;
                }

                $failedLinks[] = $link->link;
            }
        }

        return [
            'module' => $plan->module->name,
            'id' => $id,
            'url' => $this->settings->recordUrl($plan->module->name, $id),
            'links' => array_values(array_diff(array_map(fn (LinkTarget $link): string => $link->link, $plan->links), $failedLinks)),
            'failed_links' => $failedLinks,
            ...$this->verify($user, $plan, $id),
        ];
    }

    private function write(User $user, WritePlan $plan): string
    {
        if ($plan->id === null) {
            return Record::fromResponse($this->client->send($user, new CreateRecordRequest($plan->module->name, $plan->values)))->id;
        }

        if ($plan->values !== []) {
            $this->client->send($user, new UpdateRecordRequest($plan->module->name, $plan->id, $plan->values));
        }

        return $plan->id;
    }

    /**
     * @return array{verified: bool, not_kept: list<array<string, mixed>>}
     */
    private function verify(User $user, WritePlan $plan, string $id): array
    {
        if ($plan->values === []) {
            return ['verified' => true, 'not_kept' => []];
        }

        try {
            $record = Record::fromResponse($this->client->send($user, new GetRecordRequest($plan->module->name, $id)));
        } catch (ToolException) {
            return ['verified' => false, 'not_kept' => []];
        }

        $notKept = [];

        foreach ($plan->values as $name => $value) {
            $field = $plan->fields->field($name);
            $stored = $record->attributes[$name] ?? null;

            if (! FieldValue::same($field, $value, $stored)) {
                $notKept[] = ['field' => $name, 'value' => FieldValue::read($field, $stored)];
            }
        }

        return ['verified' => true, 'not_kept' => $notKept];
    }
}
