<?php

namespace App\Http\Integrations\SuiteCrm\Data;

use App\Support\Json;

/**
 * A field of a module, or a link to another one (type "link").
 */
final readonly class Field
{
    private const array LIST_TYPES = ['enum', 'multienum', 'dynamicenum', 'radioenum'];

    private const array NUMBER_TYPES = ['int', 'uint', 'long', 'float', 'double', 'decimal', 'currency'];

    private const array DATETIME_TYPES = ['datetime', 'datetimecombo'];

    public function __construct(
        public string $name,
        public string $type,
        public bool $required,
        public bool $custom,
        public bool $stored,
        public ?int $length,
        public string $relationship,
        public bool $hasDefault = false,
    ) {}

    /**
     * @param  array<array-key, mixed>  $document
     * @return array<string, self>
     */
    public static function listFromResponse(array $document): array
    {
        $fields = [];

        foreach (Json::array($document, 'data.attributes') as $name => $field) {
            $name = (string) $name;
            $source = Json::string($field, 'source');
            $length = Json::integer($field, 'len');
            $fields[$name] = new self(
                name: $name,
                type: Json::string($field, 'type'),
                required: filter_var(data_get($field, 'required'), FILTER_VALIDATE_BOOL),
                custom: $source === 'custom_fields',
                stored: $source !== 'non-db',
                length: $length > 0 ? $length : null,
                relationship: Json::string($field, 'relationship'),
                hasDefault: Json::string($field, 'default') !== '',
            );
        }

        return $fields;
    }

    public function isLink(): bool
    {
        return $this->type === 'link';
    }

    public function isList(): bool
    {
        return in_array($this->type, self::LIST_TYPES, true);
    }

    public function isMultiple(): bool
    {
        return $this->type === 'multienum';
    }

    public function isDateTime(): bool
    {
        return in_array($this->type, self::DATETIME_TYPES, true);
    }

    public function isDate(): bool
    {
        return $this->type === 'date';
    }

    public function isBoolean(): bool
    {
        return $this->type === 'bool';
    }

    /**
     * A text of several lines, such as a description.
     */
    public function isText(): bool
    {
        return in_array($this->type, ['text', 'longtext'], true);
    }

    public function isNumber(): bool
    {
        return in_array($this->type, self::NUMBER_TYPES, true);
    }
}
