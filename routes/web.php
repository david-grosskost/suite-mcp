<?php

use App\Http\Controllers\DisconnectController;
use App\Http\Controllers\SuiteCrmSignInController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

/*
 * Sign-in: Passport sends here (route "login") whoever opens Claude's
 * authorization page without being known; SuiteCRM then says who they are.
 */
Route::middleware('throttle:sign-in')->group(function (): void {
    Route::get('/login', [SuiteCrmSignInController::class, 'redirect'])->name('login');
    Route::get('/suitecrm/callback', [SuiteCrmSignInController::class, 'callback'])->name('suitecrm.callback');
});

Route::post('/disconnect', DisconnectController::class)->middleware('auth')->name('disconnect');
