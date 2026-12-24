<?php

namespace App\Support;

/**
 * The arguments of a tool call, once validated, read with their type.
 */
final readonly class Arguments
{
    /**
     * @param  array<array-key, mixed>  $values
     */
    public function __construct(private array $values) {}

    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }

    public function string(string $key): string
    {
        return $this->text($key) ?? '';
    }

    public function text(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function integer(string $key, int $default): int
    {
        $value = $this->values[$key] ?? null;

        return is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(string $key): bool
    {
        return filter_var($this->values[$key] ?? false, FILTER_VALIDATE_BOOL);
    }

    /**
     * @return list<string>
     */
    public function strings(string $key): array
    {
        return array_values(array_filter(Json::array($this->values, $key), is_string(...)));
    }

    /**
     * @return array<string, mixed>
     */
    public function map(string $key): array
    {
        $map = [];
        foreach (Json::array($this->values, $key) as $name => $value) {
            $map[(string) $name] = $value;
        }

        return $map;
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    public function rows(string $key): array
    {
        return array_values(array_filter(Json::array($this->values, $key), is_array(...)));
    }
}
