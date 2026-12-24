<?php

namespace App\Support\SuiteCrm;

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Field;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Translates values between SuiteCRM's form and the one of the tools: plain
 * text, true or false, lists, and times in UTC.
 */
final class FieldValue
{
    private const string DATE = '/^\d{4}-\d{2}-\d{2}$/D';

    private const string DATE_TIME = '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})$/D';

    /**
     * @return string|int|float|bool|list<string>|null Null when the field is empty
     */
    public static function read(Field $field, mixed $value): string|int|float|bool|array|null
    {
        if (is_bool($value)) {
            return $value;
        }

        if (! is_scalar($value) || (string) $value === '') {
            return null;
        }

        $text = Text::decode((string) $value);

        return match (true) {
            $field->isBoolean() => filter_var($text, FILTER_VALIDATE_BOOL),
            $field->isMultiple() => self::list($text),
            // SuiteCRM gives the UTC time with a wrong offset: only the time counts.
            $field->isDateTime() => preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})/', $text, $parts) === 1
                ? "{$parts[1]}T{$parts[2]}Z"
                : $text,
            $field->isDate() => substr($text, 0, 10),
            $field->isNumber() && is_numeric($text) => $text + 0,
            default => $text,
        };
    }

    /**
     * A value to filter with or to write, in SuiteCRM's form.
     */
    public static function write(Field $field, mixed $value): string
    {
        $invalid = fn (): ToolException => new ToolException('invalid_value', ['field' => $field->name, 'type' => $field->type]);

        if ($field->isMultiple() && is_array($value)) {
            $items = array_filter($value, is_string(...));

            return count($items) === count($value) ? implode(',', array_map(fn (string $item): string => "^{$item}^", $items)) : throw $invalid();
        }

        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (! is_scalar($value)) {
            throw $invalid();
        }

        $text = (string) $value;

        return match (true) {
            $text === '' => '',
            $field->isBoolean() => match (filter_var($text, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)) {
                true => '1',
                false => '0',
                null => throw $invalid(),
            },
            $field->isDateTime() => self::dateTime($text) ?? throw $invalid(),
            $field->isDate() => self::date($text) ?? throw $invalid(),
            $field->isNumber() => is_numeric($text) ? $text : throw $invalid(),
            default => $text,
        };
    }

    /**
     * Whether SuiteCRM holds this value. It drops the seconds, the spaces at
     * the ends of texts, and may change the ends of lines.
     */
    public static function same(Field $field, string $written, mixed $stored): bool
    {
        $comparable = function (string|int|float|bool|array|null $value) use ($field): mixed {
            if (is_array($value)) {
                sort($value);
            }

            return match (true) {
                $field->isBoolean() => $value === true,
                $field->isDateTime() && is_string($value) => substr($value, 0, 16),
                is_string($value) => str_replace("\r\n", "\n", trim($value)),
                is_int($value) => (float) $value,
                default => $value,
            };
        };

        $written = $comparable(self::read($field, htmlspecialchars($written, ENT_QUOTES | ENT_HTML5)));

        return $written === $comparable(self::read($field, $stored));
    }

    /**
     * @return list<string>
     */
    private static function list(string $text): array
    {
        return array_values(array_filter(explode(',', str_replace('^', '', $text)), fn (string $item): bool => $item !== ''));
    }

    private static function date(string $text): ?string
    {
        return preg_match(self::DATE, $text) === 1 && self::parse($text)?->format('Y-m-d') === $text ? $text : null;
    }

    /**
     * A time without an offset is refused: nobody could tell which one it is.
     */
    private static function dateTime(string $text): ?string
    {
        return match (true) {
            self::date($text) !== null => "{$text} 00:00:00",
            preg_match(self::DATE_TIME, $text) === 1 => self::parse($text)?->utc()->format('Y-m-d H:i:s'),
            default => null,
        };
    }

    private static function parse(string $text): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($text, 'UTC');
        } catch (Throwable) {
            return null;
        }
    }
}
