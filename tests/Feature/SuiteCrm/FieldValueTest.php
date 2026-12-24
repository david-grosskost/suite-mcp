<?php

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Field;
use App\Support\SuiteCrm\FieldValue;

function field(string $type): Field
{
    return new Field('a_field', $type, false, false, true, null, '');
}

it('reads the values of SuiteCRM', function (string $type, mixed $value, mixed $expected): void {
    expect(FieldValue::read(field($type), $value))->toBe($expected);
})->with([
    'entities' => ['name', 'L&#039;Été &amp; &lt;b&gt;', "L'Été & <b>"],
    'a time with a wrong offset' => ['datetime', '2026-07-01T10:30:00+01:00', '2026-07-01T10:30:00Z'],
    'a date' => ['date', '2026-07-01', '2026-07-01'],
    'true' => ['bool', '1', true],
    'false' => ['bool', '0', false],
    'an integer' => ['int', '15', 15],
    'an amount' => ['currency', '1250.500000', 1250.5],
    'several values' => ['multienum', '^a^,^b c^', ['a', 'b c']],
    'empty' => ['varchar', '', null],
    'a link' => ['varchar', [], null],
]);

it('writes the values in the form of SuiteCRM', function (string $type, mixed $value, string $expected): void {
    expect(FieldValue::write(field($type), $value))->toBe($expected);
})->with([
    'summer time in Paris' => ['datetime', '2026-07-01T10:30:00+02:00', '2026-07-01 08:30:00'],
    'UTC' => ['datetimecombo', '2026-07-01T10:30Z', '2026-07-01 10:30:00'],
    'a date alone' => ['datetime', '2026-07-01', '2026-07-01 00:00:00'],
    'a date' => ['date', '2026-07-01', '2026-07-01'],
    'a boolean' => ['bool', false, '0'],
    'a boolean as text' => ['bool', 'true', '1'],
    'several values' => ['multienum', ['a', 'b c'], '^a^,^b c^'],
    'a text' => ['name', "L'Été & <b>", "L'Été & <b>"],
    'nothing' => ['date', '', ''],
]);

it('refuses a value of another kind', function (string $type, mixed $value): void {
    expect(fn () => FieldValue::write(field($type), $value))->toThrow(fn (ToolException $exception) => expect($exception->reason)->toBe('invalid_value'));
})->with([
    'a time without offset' => ['datetime', '2026-07-01T10:30:00'],
    'a day that does not exist' => ['date', '2026-02-30'],
    'a relative date' => ['date', 'tomorrow'],
    'a word as an amount' => ['currency', 'beaucoup'],
    'a list in a text' => ['name', ['a']],
]);
