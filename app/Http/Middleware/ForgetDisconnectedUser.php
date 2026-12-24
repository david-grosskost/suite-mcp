<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out of the pages whoever SuiteCRM no longer accepts. Otherwise Passport
 * would give Claude a new token at once, refused at its first call, without end.
 */
class ForgetDisconnectedUser
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user instanceof User && ! $user->isConnectedToSuiteCrm()) {
            Auth::guard('web')->logout();
        }

        return $next($request);
    }
}
