<?php

namespace App\Exceptions;

/**
 * SuiteCRM does not answer: network, delay or server error.
 */
final class SuiteCrmUnreachable extends ToolException
{
    public function __construct()
    {
        parent::__construct('unreachable');
    }
}
