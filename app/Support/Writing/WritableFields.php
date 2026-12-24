<?php

namespace App\Support\Writing;

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Field;
use App\Support\SuiteCrm\FieldValue;
use App\Support\SuiteCrm\ModuleFields;

/**
 * Which fields may be written, and with what.
 */
final class WritableFields
{
    /** Kept by SuiteCRM itself. */
    private const array PROTECTED = [
        'id', 'deleted', 'date_entered', 'date_modified', 'created_by', 'created_by_name', 'modified_user_id', 'modified_by_name',
    ];

    private const array REFUSED_TYPES = ['file', 'image', 'function', 'html', 'iframe'];

    /**
     * Checks the values given by the model and turns them into SuiteCRM's form.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    public static function convert(ModuleFields $fields, array $values): array
    {
        $converted = [];

        foreach ($values as $name => $value) {
            if (in_array(strtolower($name), self::PROTECTED, true)) {
                throw new ToolException('field_protected', ['field' => $name]);
            }

            $field = $fields->field($name);

            if (! self::isWritable($field)) {
                throw new ToolException('field_not_writable', ['field' => $name]);
            }

            $text = FieldValue::write($field, $value);

            if ($text === '' && $field->required) {
                throw new ToolException('field_required', ['field' => $name]);
            }

            if ($name === 'email1' && $text !== '' && filter_var($text, FILTER_VALIDATE_EMAIL) === false) {
                throw new ToolException('invalid_value', ['field' => $name, 'type' => 'email']);
            }

            if ($field->length !== null && ! $field->isNumber() && mb_strlen($text) > $field->length) {
                throw new ToolException('value_too_long', ['field' => $name, 'max' => $field->length]);
            }

            $converted[$name] = $text;
        }

        return $converted;
    }

    public static function isWritable(Field $field): bool
    {
        if (in_array($field->name, self::PROTECTED, true) || in_array($field->type, self::REFUSED_TYPES, true)) {
            return false;
        }

        // Outside of the database, only the main address and the identifiers of
        // linked records (account_id) are really kept.
        return $field->stored || $field->name === 'email1' || str_ends_with($field->name, '_id');
    }

    /**
     * The required fields a new record would lack. SuiteCRM would not say.
     *
     * @param  array<string, string>  $values
     * @return list<string>
     */
    public static function missing(ModuleFields $fields, array $values): array
    {
        $missing = [];

        foreach ($fields->fields() as $field) {
            // "account_name" is only shown: "account_id" is what is written.
            $name = $field->stored ? $field->name : (string) preg_replace('/_name$/', '_id', $field->name);

            // SuiteCRM fills these in by itself.
            if ($field->hasDefault || $field->isBoolean()) {
                continue;
            }

            if ($field->required && $fields->has($name) && self::isWritable($fields->field($name)) && ($values[$name] ?? '') === '') {
                $missing[] = $name;
            }
        }

        return array_values(array_unique($missing));
    }
}
