<?php

namespace App\Exceptions;

/**
 * SuiteCRM no longer accepts the person's tokens: they have to sign in again.
 */
final class ConnectionLost extends ToolException
{
    public function __construct()
    {
        parent::__construct('connection_lost');
    }
}
