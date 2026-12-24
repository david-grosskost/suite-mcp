<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Server\Attributes\Name;

#[Name('prepare-meeting')]
final class PrepareMeetingPrompt extends SuiteCrmPrompt
{
    protected const string ARGUMENT = 'who';
}
