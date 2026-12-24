<?php

namespace App\Http\Integrations\SuiteCrm\Data;

use App\Exceptions\SuiteCrmRejected;
use App\Support\Json;

/**
 * A record as SuiteCRM returns it. "type" is the object's name (Account), not
 * the module's (Accounts).
 */
final readonly class Record
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string>  $links  Link names, by target module (one per module)
     */
    public function __construct(
        public string $type,
        public string $id,
        public array $attributes,
        public array $links = [],
    ) {}

    /**
     * @param  array<array-key, mixed>  $document
     */
    public static function fromResponse(array $document): self
    {
        return self::fromData(Json::array($document, 'data')) ?? throw new SuiteCrmRejected;
    }

    /**
     * @param  array<array-key, mixed>  $document
     * @return list<self>
     */
    public static function listFromResponse(array $document): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $data): ?self => self::fromData(Json::array($data)),
            Json::array($document, 'data'),
        )));
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function fromData(array $data): ?self
    {
        $id = Json::string($data, 'id');

        if ($id === '') {
            return null;
        }

        $attributes = [];
        foreach (Json::array($data, 'attributes') as $name => $value) {
            $attributes[(string) $name] = $value;
        }

        $links = [];
        foreach (Json::array($data, 'relationships') as $module => $relationship) {
            $links[(string) $module] = basename(Json::string($relationship, 'links.related'));
        }

        return new self(Json::string($data, 'type'), $id, $attributes, $links);
    }
}
