<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * One line per call of a tool: who, what, on which record, how long, result.
 * Never a field value, a filter, a token or a text of SuiteCRM.
 */
final class AuditLog
{
    public function record(User $user, string $tool, Arguments $arguments, float $startedAt, string $result): void
    {
        Log::info('MCP tool', [
            'user' => $user->id,
            'tool' => $tool,
            // Not when it is unknown: the model may have put anything there.
            'module' => $result === 'unknown_module' ? null : self::matching('/^\w{1,64}$/D', $arguments->text('module')),
            'record' => self::matching('/^[a-f0-9][a-f0-9-]{0,35}$/iD', $arguments->text('id')),
            'ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'result' => $result,
        ]);
    }

    private static function matching(string $pattern, ?string $value): ?string
    {
        return $value !== null && preg_match($pattern, $value) === 1 ? $value : null;
    }
}
