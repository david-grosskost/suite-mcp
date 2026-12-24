<?php

use App\Http\Integrations\SuiteCrm\Requests\ListModulesRequest;
use App\Http\Integrations\SuiteCrm\Requests\TokenRequest;
use Saloon\Http\Faking\MockResponse;

it('says that all is well', function (): void {
    fakeSuiteCrm([ListModulesRequest::class => unauthorized(), TokenRequest::class => tokenError('invalid_request', 400)]);

    $this->artisan('crm:check')->expectsOutputToContain('Tout est prêt')->assertSuccessful();
});

it('tells what to fix, without the secret', function (MockResponse $api, MockResponse $token, string $expected): void {
    fakeSuiteCrm([ListModulesRequest::class => $api, TokenRequest::class => $token]);

    $this->artisan('crm:check')
        ->expectsOutputToContain($expected)
        ->doesntExpectOutputToContain('test-client-secret')
        ->assertFailed();
})->with([
    'no API keys' => [fn () => MockResponse::make('Fatal error', 500), fn () => tokenResponse(), 'ses clés manquent'],
    'another site' => [fn () => MockResponse::make('', 404), fn () => tokenResponse(), 'pas comme un SuiteCRM 8'],
    'unknown client' => [fn () => unauthorized(), fn () => tokenError('unknown_error', 500), 'ne connaît pas ce client'],
    'wrong secret' => [fn () => unauthorized(), fn () => tokenError('invalid_client', 401), 'refuse ce client'],
]);

it('names an empty setting before calling anything', function (): void {
    config(['suitecrm.client_secret' => null]);
    $crm = fakeSuiteCrm();

    $this->artisan('crm:check')->expectsOutputToContain('SUITECRM_CLIENT_SECRET est vide')->assertFailed();

    $crm->assertNothingSent();
});
