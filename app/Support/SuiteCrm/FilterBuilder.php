<?php

namespace App\Support\SuiteCrm;

use App\Exceptions\ToolException;

/**
 * Turns the conditions of a search into SuiteCRM's form, every field checked.
 */
final class FilterBuilder
{
    /** Name given to the model => operator of SuiteCRM. */
    public const array OPERATORS = [
        'equals' => 'eq',
        'not_equals' => 'neq',
        'contains' => 'like',
        'starts_with' => 'like',
        'greater_than' => 'gt',
        'greater_or_equal' => 'gte',
        'less_than' => 'lt',
        'less_or_equal' => 'lte',
    ];

    /**
     * @param  list<array<array-key, mixed>>  $conditions  Each with field, operator and value
     * @return array<string, array<string, string>|string>
     */
    public static function build(ModuleFields $fields, array $conditions, bool $any): array
    {
        $filter = [];

        foreach ($conditions as $condition) {
            $name = is_string($condition['field'] ?? null) ? $condition['field'] : '';
            $operator = is_string($condition['operator'] ?? null) ? $condition['operator'] : '';
            $suiteCrmOperator = self::OPERATORS[$operator] ?? throw new ToolException('invalid_operator');
            $field = $fields->searchable($name);

            // "contains" compares texts: no conversion.
            $value = $suiteCrmOperator === 'like'
                ? self::pattern($operator, $condition['value'] ?? null)
                : FieldValue::write($field, $condition['value'] ?? null);

            // SuiteCRM looks for these words in the whole condition, value
            // included, then forgets the "owner" and "group" restrictions.
            if (preg_match('/email[12]/i', $value) === 1) {
                throw new ToolException('email_filter');
            }

            if (isset($filter[$field->name][$suiteCrmOperator])) {
                throw new ToolException('duplicate_condition', ['field' => $name]);
            }

            $filter[$field->name][$suiteCrmOperator] = $value;
        }

        return $any && count($conditions) > 1 ? ['operator' => 'or', ...$filter] : $filter;
    }

    private static function pattern(string $operator, mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        if (trim($text) === '') {
            throw new ToolException('empty_pattern');
        }

        $escaped = addcslashes($text, '%_\\');

        return $operator === 'starts_with' ? "{$escaped}%" : "%{$escaped}%";
    }
}
