<?php

namespace App\Support\SuiteCrm;

/**
 * SuiteCRM stores and returns its texts with HTML entities: L&#039;Atelier.
 */
final class Text
{
    public static function decode(string $value): string
    {
        return html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
