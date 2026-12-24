<?php

namespace App\Http\Controllers;

use App\Actions\Authentication\DisconnectUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * The "Déconnecter" button of the home page.
 */
class DisconnectController extends Controller
{
    public function __invoke(Request $request, DisconnectUser $disconnect): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $disconnect->handle($user);
            Log::info('Disconnected', ['user' => $user->id]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('disconnected', true);
    }
}
