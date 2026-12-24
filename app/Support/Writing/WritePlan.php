<?php

namespace App\Support\Writing;

use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Support\SuiteCrm\ModuleFields;

/**
 * A writing, checked and ready: what the preview shows is what is sent.
 */
final readonly class WritePlan
{
    /**
     * @param  string|null  $id  Null: a new record
     * @param  array<string, string>  $values  In SuiteCRM's form
     * @param  list<LinkTarget>  $links
     * @param  array<string, mixed>  $before  The record as it is now, in SuiteCRM's form
     * @param  list<string>  $warnings
     * @param  bool  $attended  The person takes part in this new call or meeting
     */
    public function __construct(
        public Module $module,
        public ModuleFields $fields,
        public ?string $id,
        public array $values,
        public array $links = [],
        public array $before = [],
        public array $warnings = [],
        public bool $attended = false,
    ) {}

    /**
     * What a confirmation token is tied to.
     *
     * @return array<array-key, mixed>
     */
    public function content(): array
    {
        $values = $this->values;
        ksort($values);

        return [
            $this->module->name,
            $this->id,
            $values,
            array_map(fn (LinkTarget $link): array => [$link->link, $link->module->name, $link->id], $this->links),
        ];
    }

    /**
     * The state of the record: SuiteCRM's last change is only known to the
     * minute, so its other values count too.
     *
     * @return array<array-key, mixed>
     */
    public function recordState(): array
    {
        $state = array_filter($this->before, is_scalar(...));
        ksort($state);

        return $state;
    }
}
