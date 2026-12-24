<?php

namespace App\Exceptions;

/**
 * The record does not exist, or was deleted.
 */
final class RecordNotFound extends ToolException
{
    public function __construct()
    {
        parent::__construct('record_not_found');
    }
}
