<?php

namespace App\Http\Controllers;

use App\Actions\Authentication\CompleteSignIn;
use App\Actions\Authentication\StartSignIn;
use App\Exceptions\SuiteCrmUnreachable;
use App\Exceptions\ToolException;
use App\Support\Json;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Sign-in with SuiteCRM: this app never sees the password.
 */
class SuiteCrmSignInController extends Controller
{
    public function redirect(Request $request, StartSignIn $start): RedirectResponse
    {
        return redirect()->away($start->handle($request->session()));
    }

    public function callback(Request $request, CompleteSignIn $complete): RedirectResponse|Response
    {
        // Taken out at once: an answer is accepted only once.
        $expected = $request->session()->pull(StartSignIn::SESSION_KEY);
        $state = Json::string($expected, 'state');

        if ($state === '' || ! hash_equals($state, $this->text($request, 'state'))) {
            return $this->failed('expired', 400);
        }

        if ($request->query->has('error')) {
            return $this->failed('refused', 403);
        }

        $code = $this->text($request, 'code');

        if ($code === '') {
            return $this->failed('expired', 400);
        }

        try {
            $user = $complete->handle($code, Json::string($expected, 'verifier'));
        } catch (SuiteCrmUnreachable) {
            return $this->failed('unreachable', 503);
        } catch (ToolException $exception) {
            Log::warning('SuiteCRM sign-in failed', ['reason' => $exception->reason]);

            return $exception->reason === 'misconfigured'
                ? $this->failed('misconfigured', 500)
                : $this->failed('rejected', 400);
        }

        Auth::guard('web')->login($user);
        Log::info('SuiteCRM sign-in', ['user' => $user->id]);

        return redirect()->intended(route('home'));
    }

    private function failed(string $reason, int $status): Response
    {
        return response()->view('sign-in-failed', ['reason' => $reason], $status);
    }

    private function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : '';
    }
}
