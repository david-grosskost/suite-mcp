<?php

use App\Http\Middleware\EnsureSuiteCrmConnection;
use App\Mcp\Servers\SuiteCrmServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Http\Middleware\CheckToken;

/*
 * OAuth for Claude: metadata and dynamic registration of clients. The limit
 * only counts the registrations.
 */
Route::middleware('throttle:oauth')->group(function (): void {
    Mcp::oauthRoutes();
});

Mcp::web('/mcp', SuiteCrmServer::class)->middleware([
    'auth:api',
    CheckToken::using(Registrar::OAUTH_SCOPE),
    'throttle:mcp',
    EnsureSuiteCrmConnection::class,
]);
