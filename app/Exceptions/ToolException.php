<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Something a tool refuses or cannot do. Its message is shown to the model: a
 * short French sentence from lang/fr/suitecrm.php, which never holds a value
 * read in SuiteCRM, an internal address or a raw answer.
 */
class ToolException extends RuntimeException
{
    /**
     * @param  string  $reason  Key of the message, also written in the log
     * @param  array<string, string|int>  $replace
     */
    public function __construct(public readonly string $reason, array $replace = [])
    {
        $message = __("suitecrm.errors.{$reason}", $replace);

        parent::__construct(is_string($message) ? $message : $reason);
    }
}
