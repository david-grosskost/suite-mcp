<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Server\Attributes\Name;

#[Name('open-opportunities')]
final class OpenOpportunitiesPrompt extends SuiteCrmPrompt
{
    protected const string ARGUMENT = 'period';

    protected const bool ARGUMENT_REQUIRED = false;
}
