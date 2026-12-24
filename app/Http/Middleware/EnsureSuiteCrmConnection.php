<?php

namespace App\Http\Middleware;

use App\Actions\Authentication\RenewSuiteCrmTokens;
use App\Exceptions\ConnectionLost;
use App\Exceptions\ToolException;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On /mcp: a person SuiteCRM no longer accepts gets a 401, which is what makes
 * Claude offer to sign in again. A tool alone could only answer an error.
 */
class EnsureSuiteCrmConnection
{
    public function __construct(private readonly RenewSuiteCrmTokens $tokens) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        try {
            $this->tokens->handle($user);
        } catch (ConnectionLost) {
            throw new AuthenticationException;
        } catch (ToolException) {
            // SuiteCRM is down or badly set: the tool will say so. The person
            // stays signed in.
        }

        $response = $next($request);

        // Refused during the call: disabled in SuiteCRM since the last refresh.
        if (! $user->isConnectedToSuiteCrm()) {
            throw new AuthenticationException;
        }

        return $response;
    }
}
