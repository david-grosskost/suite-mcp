<?php

namespace App\Http\Integrations\SuiteCrm\Data;

use App\Support\Json;
use App\Support\SuiteCrm\Text;

/**
 * A module the person can see, with what their roles allow.
 */
final readonly class Module
{
    /**
     * @param  list<string>  $access
     */
    public function __construct(public string $name, public string $label, public array $access) {}

    /**
     * @param  array<array-key, mixed>  $document
     * @return array<string, self>
     */
    public static function listFromResponse(array $document): array
    {
        $modules = [];

        foreach (Json::array($document, 'data.attributes') as $name => $module) {
            $name = (string) $name;
            $label = Text::decode(Json::string($module, 'label'));
            $modules[$name] = new self(
                $name,
                $label === '' ? $name : $label,
                array_values(array_filter(Json::array($module, 'access'), is_string(...))),
            );
        }

        return $modules;
    }

    public function allows(string $action): bool
    {
        return in_array($action, $this->access, true);
    }
}
