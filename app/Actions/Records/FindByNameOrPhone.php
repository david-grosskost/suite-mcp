<?php

namespace App\Actions\Records;

use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Http\Integrations\SuiteCrm\Requests\ListRecordsRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\Json;
use App\Support\SuiteCrm\FilterBuilder;
use App\Support\SuiteCrm\ModuleCatalog;
use App\Support\SuiteCrm\ModuleFields;
use App\Support\SuiteCrm\RecordPresenter;

/**
 * People and companies by their name or phone number, in every module at once.
 *
 * @phpstan-import-type PresentedRecord from RecordPresenter
 */
final readonly class FindByNameOrPhone
{
    private const int LIMIT = 10;

    /** Those of a number that count: without the country code nor the first 0. */
    private const int PHONE_DIGITS = 9;

    private const int MIN_PHONE_DIGITS = 6;

    public function __construct(
        private ModuleCatalog $catalog,
        private SuiteCrmClient $client,
        private RecordPresenter $presenter,
    ) {}

    /**
     * @return array{records: list<PresentedRecord>, searched_modules: list<string>, incomplete_modules: list<string>}
     */
    public function handle(User $user, string $text): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        $digits = self::phoneDigits($text);
        $records = [];
        $searched = [];
        $incomplete = [];

        foreach (array_intersect_key($this->catalog->all($user), array_flip(FindByEmail::MODULES)) as $module) {
            try {
                $fields = $this->catalog->fields($user, $module);
                $found = $digits === null
                    ? $this->byName($user, $module, $fields, $text)
                    : $this->byPhone($user, $module, $fields, $digits);
            } catch (SuiteCrmAccessDenied) {
                continue;
            }

            $searched[] = $module->name;

            if (count($found) > self::LIMIT) {
                $incomplete[] = $module->name;
            }

            foreach (array_slice($found, 0, self::LIMIT) as $record) {
                $records[] = $this->presenter->present($module, $fields, $record, $this->names($fields));
            }
        }

        return ['records' => $records, 'searched_modules' => $searched, 'incomplete_modules' => $incomplete];
    }

    /**
     * SuiteCRM keeps first and last names apart and cannot search both together:
     * "Léa Martin", then "Martin Léa", then the whole in one field ("De La Tour").
     *
     * @return list<Record>
     */
    private function byName(User $user, Module $module, ModuleFields $fields, string $text): array
    {
        if (! $fields->has('last_name') || ! $fields->has('first_name')) {
            return $this->search($user, $module, $fields, FilterBuilder::build($fields, [self::contains('name', $text)], false));
        }

        $words = explode(' ', $text);

        if (count($words) > 1) {
            $last = array_pop($words);
            $first = array_shift($words);
            $orders = [
                [$first, implode(' ', [...$words, $last])],
                [$last, implode(' ', [$first, ...$words])],
            ];

            foreach ($orders as [$firstName, $lastName]) {
                $found = $this->search($user, $module, $fields, FilterBuilder::build($fields, [
                    self::contains('first_name', $firstName),
                    self::contains('last_name', $lastName),
                ], false));

                if ($found !== []) {
                    return $found;
                }
            }
        }

        $conditions = [self::contains('first_name', $text), self::contains('last_name', $text)];

        // The company of a lead is only a text.
        if ($fields->has('account_name') && $fields->field('account_name')->stored) {
            $conditions[] = self::contains('account_name', $text);
        }

        return $this->search($user, $module, $fields, FilterBuilder::build($fields, $conditions, true));
    }

    /**
     * Numbers are typed in every way (01 23…, +33 1.23…): any character is
     * allowed between two digits, then the digits alone are compared.
     *
     * @return list<Record>
     */
    private function byPhone(User $user, Module $module, ModuleFields $fields, string $digits): array
    {
        $phones = $this->phoneFields($fields);

        if ($phones === []) {
            return [];
        }

        $pattern = '%'.implode('%', str_split($digits)).'%';
        $filter = array_fill_keys($phones, ['like' => $pattern]);
        $found = $this->search($user, $module, $fields, count($phones) > 1 ? ['operator' => 'or', ...$filter] : $filter);

        return array_values(array_filter($found, function (Record $record) use ($phones, $digits): bool {
            foreach ($phones as $phone) {
                if (str_contains((string) preg_replace('/\D/', '', Json::string($record->attributes, $phone)), $digits)) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * One more than what is given, to know whether there are others.
     *
     * @param  array<string, array<string, string>|string>  $filter
     * @return list<Record>
     */
    private function search(User $user, Module $module, ModuleFields $fields, array $filter): array
    {
        return Record::listFromResponse($this->client->send($user, new ListRecordsRequest(
            $module->name, $this->names($fields), self::LIMIT + 1, filter: $filter, sort: '-date_modified',
        )));
    }

    /**
     * @return list<string>
     */
    private function names(ModuleFields $fields): array
    {
        return array_values(array_unique([...$fields->selection([]), ...$this->phoneFields($fields)]));
    }

    /**
     * @return list<string>
     */
    private function phoneFields(ModuleFields $fields): array
    {
        return array_values(array_filter(
            array_keys($fields->fields()),
            fn (string $name): bool => str_starts_with($name, 'phone_') && $name !== 'phone_fax' && $fields->field($name)->stored,
        ));
    }

    /**
     * @return array{field: string, operator: string, value: string}
     */
    private static function contains(string $field, string $text): array
    {
        return ['field' => $field, 'operator' => 'contains', 'value' => $text];
    }

    /**
     * The digits to look for, or null when the text is a name.
     */
    private static function phoneDigits(string $text): ?string
    {
        if (preg_match('#^\+?[\d\s.()/-]+$#D', $text) !== 1) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', $text);

        if (strlen($digits) < self::MIN_PHONE_DIGITS) {
            throw new ToolException('phone_too_short', ['min' => self::MIN_PHONE_DIGITS]);
        }

        return substr(ltrim($digits, '0'), -self::PHONE_DIGITS);
    }
}
