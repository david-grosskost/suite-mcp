<?php

namespace App\Actions\Records;

use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\SuiteCrmRejected;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\GetRelatedRecordsRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\Json;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\RecordPresenter;

/**
 * The calls, meetings, tasks and notes tied to a record, the latest first.
 *
 * @phpstan-import-type PresentedRecord from RecordPresenter
 */
final readonly class GetRecordActivities
{
    private const string LINKS = '/^(?:old)?(calls|meetings|tasks|notes)(?:_parent)?$/';

    /** The date that places each kind in time. */
    private const array DATES = ['calls' => 'date_start', 'meetings' => 'date_start', 'tasks' => 'date_due', 'notes' => 'date_entered'];

    private const array FIELDS = [
        'name', 'status', 'direction', 'priority', 'date_start', 'date_end', 'date_due', 'date_entered',
        'duration_hours', 'duration_minutes', 'description', 'filename', 'contact_name', 'assigned_user_name',
    ];

    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private RecordPresenter $presenter,
    ) {}

    /**
     * @return array{activities: list<array<string, mixed>>, has_more: bool, unavailable: list<string>}
     */
    public function handle(User $user, string $moduleName, string $id, int $limit): array
    {
        $module = $this->catalog->module($user, $moduleName);
        $activities = [];
        $unavailable = [];
        $hasMore = false;

        foreach (array_keys($this->catalog->fields($user, $module)->links()) as $link) {
            if (preg_match(self::LINKS, $link, $parts) !== 1) {
                continue;
            }

            $date = self::DATES[$parts[1]];

            try {
                $document = $this->client->send($user, new GetRelatedRecordsRequest($module->name, $id, $link, $limit, sort: "-{$date}"));
            } catch (SuiteCrmAccessDenied|SuiteCrmRejected) {
                $unavailable[] = $link;

                continue;
            }

            $hasMore = $hasMore || Json::integer($document, 'meta.total-pages') > 1;

            foreach (Record::listFromResponse($document) as $record) {
                $target = $this->catalog->moduleOfType($user, $record->type);

                if ($target !== null) {
                    $fields = $this->catalog->fields($user, $target);
                    $names = array_values(array_filter(self::FIELDS, $fields->has(...)));
                    $presented = $this->presenter->present($target, $fields, $record, $names);
                    // Keyed: the same one may come by two links.
                    $activities["{$target->name}:{$record->id}"] = ['date' => data_get($presented, "fields.{$date}"), ...$presented];
                }
            }
        }

        $activities = array_values($activities);
        usort($activities, fn (array $a, array $b): int => Json::string($b, 'date') <=> Json::string($a, 'date'));

        return [
            'activities' => array_slice($activities, 0, $limit),
            'has_more' => $hasMore || count($activities) > $limit,
            'unavailable' => $unavailable,
        ];
    }
}
