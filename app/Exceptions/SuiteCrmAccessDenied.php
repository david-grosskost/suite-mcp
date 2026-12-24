<?php

namespace App\Exceptions;

/**
 * SuiteCRM refuses: the person's role or groups do not allow it.
 */
final class SuiteCrmAccessDenied extends ToolException
{
    public function __construct()
    {
        parent::__construct('access_denied');
    }
}
