<?php

namespace App\Support;

/**
 * Reads values of a decoded JSON document without trusting their types.
 */
final class Json
{
    /**
     * @return array<array-key, mixed>
     */
    public static function array(mixed $data, string $path = ''): array
    {
        $value = $path === '' ? $data : data_get($data, $path);

        return is_array($value) ? $value : [];
    }

    public static function string(mixed $data, string $path): string
    {
        $value = data_get($data, $path);

        return is_scalar($value) ? (string) $value : '';
    }

    public static function integer(mixed $data, string $path): int
    {
        $value = data_get($data, $path);

        return is_numeric($value) ? (int) $value : 0;
    }
}
