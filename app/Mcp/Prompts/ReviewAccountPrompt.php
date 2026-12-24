<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Server\Attributes\Name;

#[Name('review-account')]
final class ReviewAccountPrompt extends SuiteCrmPrompt
{
    protected const string ARGUMENT = 'account';
}
