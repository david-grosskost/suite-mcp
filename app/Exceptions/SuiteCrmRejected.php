<?php

namespace App\Exceptions;

/**
 * SuiteCRM refuses the request for a reason of its own.
 */
final class SuiteCrmRejected extends ToolException
{
    public function __construct()
    {
        parent::__construct('rejected');
    }
}
