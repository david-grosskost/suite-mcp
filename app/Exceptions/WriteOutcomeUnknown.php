<?php

namespace App\Exceptions;

/**
 * SuiteCRM did not answer a write: it may have been done.
 */
final class WriteOutcomeUnknown extends ToolException
{
    public function __construct()
    {
        parent::__construct('write_outcome_unknown');
    }
}
