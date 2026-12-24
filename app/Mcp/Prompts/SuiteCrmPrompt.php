<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

/**
 * A ready-made request, offered to the person by Claude. Its texts are in
 * lang/fr/prompts.php, under the name of the prompt.
 */
abstract class SuiteCrmPrompt extends Prompt
{
    /** Name of its only argument. */
    protected const string ARGUMENT = '';

    protected const bool ARGUMENT_REQUIRED = true;

    public function handle(Request $request): Response
    {
        $value = $request->validate([
            static::ARGUMENT => [static::ARGUMENT_REQUIRED ? 'required' : 'nullable', 'string', 'max:200'],
        ])[static::ARGUMENT] ?? null;

        return Response::text(is_string($value) && $value !== ''
            ? $this->line('text', [static::ARGUMENT => $value])
            : $this->line('text_without_argument'));
    }

    public function title(): string
    {
        return $this->line('title');
    }

    public function description(): string
    {
        return $this->line('description');
    }

    /**
     * @return list<Argument>
     */
    public function arguments(): array
    {
        return [new Argument(static::ARGUMENT, $this->line('argument'), static::ARGUMENT_REQUIRED)];
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        $line = __("prompts.{$this->name()}.{$key}", $replace);

        return is_string($line) ? $line : '';
    }
}
