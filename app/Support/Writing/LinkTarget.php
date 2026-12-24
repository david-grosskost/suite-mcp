<?php

namespace App\Support\Writing;

use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Http\Integrations\SuiteCrm\Data\Record;
use App\Support\Json;
use App\Support\SuiteCrm\Text;

/**
 * A record to tie to the one written, by a link of the latter.
 */
final readonly class LinkTarget
{
    public function __construct(
        public string $link,
        public Module $module,
        public string $id,
        public string $name,
    ) {}

    public static function to(string $link, Module $module, Record $record): self
    {
        return new self($link, $module, $record->id, Text::decode(Json::string($record->attributes, 'name')));
    }
}
