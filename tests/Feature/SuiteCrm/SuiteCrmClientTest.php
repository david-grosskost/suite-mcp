<?php

use App\Exceptions\ConnectionLost;
use App\Exceptions\RecordNotFound;
use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\SuiteCrmRejected;
use App\Exceptions\SuiteCrmUnreachable;
use App\Exceptions\ToolException;
use App\Exceptions\WriteOutcomeUnknown;
use App\Http\Integrations\SuiteCrm\Requests\CreateRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListRecordsRequest;
use App\Http\Integrations\SuiteCrm\Requests\TokenRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

function sendAs(User $user, $request): array
{
    return app(SuiteCrmClient::class)->send($user, $request);
}

it('calls SuiteCRM with the token of the person', function (): void {
    $user = User::factory()->create(['suitecrm_access_token' => 'access-camille']);
    $crm = fakeSuiteCrm([GetRecordRequest::class => recordResponse('Account', 'a-1')]);

    sendAs($user, new GetRecordRequest('Accounts', 'a-1'));

    $sent = $crm->getLastPendingRequest();
    expect($sent->getUrl())->toBe('https://crm.test/legacy/Api/V8/module/Accounts/a-1')
        ->and($sent->headers()->get('Authorization'))->toBe('Bearer access-camille');
});

it('always sends a page size', function (): void {
    $crm = fakeSuiteCrm([ListRecordsRequest::class => listResponse([])]);

    sendAs(User::factory()->create(), new ListRecordsRequest('Accounts', ['name'], 20, 2, ['name' => ['like' => "%L'Été%"]], '-name'));

    expect($crm->getLastPendingRequest()->query()->all())->toBe([
        'fields' => ['Accounts' => 'name'],
        'page' => ['size' => 20, 'number' => 2],
        'filter' => ['name' => ['like' => "%L'Été%"]],
        'sort' => '-name',
    ]);
});

it('turns the errors of SuiteCRM into its own, without their text', function (string $detail, string $exception): void {
    fakeSuiteCrm([GetRecordRequest::class => apiError($detail)]);

    expect(fn () => sendAs(User::factory()->create(), new GetRecordRequest('Accounts', 'a-1')))
        ->toThrow(function (Throwable $thrown) use ($exception, $detail): void {
            expect($thrown)->toBeInstanceOf($exception)
                ->and($thrown->getMessage())->not->toContain($detail)
                ->and($thrown->getPrevious())->toBeNull();
        });
})->with([
    'role' => ['[SuiteCRM] [AccessDeniedException] ', SuiteCrmAccessDenied::class],
    'module' => ['[SuiteCRM] [Not Allowed] The API user does not have access to this module.', SuiteCrmAccessDenied::class],
    'record' => ['Accounts module with id a-1 is not found', RecordNotFound::class],
    'other' => ['Filter field secret-value in Accounts module is not found', SuiteCrmRejected::class],
]);

it('reads again once when SuiteCRM fails, and never writes twice', function (): void {
    $user = User::factory()->create();
    $crm = fakeSuiteCrm([
        GetRecordRequest::class => MockResponse::make('Fatal error in /var/www', 500),
        CreateRecordRequest::class => MockResponse::make('Fatal error in /var/www', 500),
    ]);

    expect(fn () => sendAs($user, new GetRecordRequest('Accounts', 'a-1')))->toThrow(SuiteCrmUnreachable::class)
        ->and(sentCount($crm, GetRecordRequest::class))->toBe(2)
        ->and(fn () => sendAs($user, new CreateRecordRequest('Accounts', ['name' => 'X'])))->toThrow(WriteOutcomeUnknown::class)
        ->and(sentCount($crm, CreateRecordRequest::class))->toBe(1);
});

it('refuses a redirection instead of following it with the token', function (): void {
    $crm = fakeSuiteCrm([GetRecordRequest::class => MockResponse::make('', 302, ['Location' => 'https://elsewhere.test'])]);

    expect(fn () => sendAs(User::factory()->create(), new GetRecordRequest('Accounts', 'a-1')))->toThrow(SuiteCrmUnreachable::class)
        ->and($crm->getLastPendingRequest()->config()->get('allow_redirects'))->toBeFalse();
});

it('refreshes a token that is over, and keeps both new tokens', function (): void {
    $user = User::factory()->expired()->create(['suitecrm_refresh_token' => 'refresh-old']);
    $crm = fakeSuiteCrm([TokenRequest::class => tokenResponse(), GetRecordRequest::class => recordResponse('Account', 'a-1')]);

    sendAs($user, new GetRecordRequest('Accounts', 'a-1'));

    $crm->assertSent(fn ($request, $response): bool => $request instanceof TokenRequest
        && $response->getPendingRequest()->body()->get('refresh_token') === 'refresh-old');
    expect($crm->getLastPendingRequest()->headers()->get('Authorization'))->toBe('Bearer access-new')
        ->and($user->fresh()->suitecrm_refresh_token)->toBe('refresh-new')
        ->and($user->fresh()->suitecrm_token_expires_at->isFuture())->toBeTrue();
});

it('uses the tokens another call has just renewed, instead of refreshing twice', function (): void {
    // Two calls loaded the same person before either refreshed.
    $user = User::factory()->expired()->create();
    $first = User::query()->find($user->id);
    $second = User::query()->find($user->id);
    $crm = fakeSuiteCrm([TokenRequest::class => tokenResponse(), GetRecordRequest::class => recordResponse('Account', 'a-1')]);

    sendAs($first, new GetRecordRequest('Accounts', 'a-1'));
    sendAs($second, new GetRecordRequest('Accounts', 'a-1'));

    expect(sentCount($crm, TokenRequest::class))->toBe(1)
        ->and($crm->getLastPendingRequest()->headers()->get('Authorization'))->toBe('Bearer access-new');
});

it('holds a lock of the person while it refreshes', function (): void {
    $user = User::factory()->expired()->create();
    $free = null;
    fakeSuiteCrm([
        TokenRequest::class => function () use ($user, &$free): MockResponse {
            $free = Cache::lock("suitecrm-tokens:{$user->id}", 1)->get();

            return tokenResponse();
        },
        GetRecordRequest::class => recordResponse('Account', 'a-1'),
    ]);

    sendAs($user, new GetRecordRequest('Accounts', 'a-1'));

    expect($free)->toBeFalse()
        ->and(Cache::lock("suitecrm-tokens:{$user->id}", 1)->get())->toBeTrue();
});

it('refreshes once when SuiteCRM refuses a token before its end', function (): void {
    $user = User::factory()->create();
    $crm = fakeSuiteCrm([
        TokenRequest::class => tokenResponse(),
        GetRecordRequest::class => fn (PendingRequest $request): MockResponse => $request->headers()->get('Authorization') === 'Bearer access-new'
            ? recordResponse('Account', 'a-1')
            : unauthorized(),
    ]);

    expect(sendAs($user, new GetRecordRequest('Accounts', 'a-1'))['data']['id'])->toBe('a-1')
        ->and(sentCount($crm, TokenRequest::class))->toBe(1);
});

it('forgets the tokens SuiteCRM no longer accepts', function (MockResponse $refusal): void {
    $user = User::factory()->expired()->create();
    fakeSuiteCrm([TokenRequest::class => $refusal]);

    expect(fn () => sendAs($user, new GetRecordRequest('Accounts', 'a-1')))->toThrow(ConnectionLost::class)
        ->and($user->fresh()->isConnectedToSuiteCrm())->toBeFalse();
})->with([
    'token over or revoked' => [fn () => tokenError('invalid_request', 401, 'The refresh token is invalid.')],
    'person disabled' => [fn () => tokenError('unknown_error', 500, 'Not Authorized')],
]);

it('forgets the tokens of a person disabled between two refreshes', function (): void {
    $user = User::factory()->create();
    fakeSuiteCrm([GetRecordRequest::class => apiError('Not found')]);

    expect(fn () => sendAs($user, new GetRecordRequest('Accounts', 'a-1')))->toThrow(ConnectionLost::class)
        ->and($user->fresh()->isConnectedToSuiteCrm())->toBeFalse();
});

it('keeps everyone signed in when the fault is not theirs', function (MockResponse $failure): void {
    $user = User::factory()->expired()->create();
    fakeSuiteCrm([TokenRequest::class => $failure]);

    expect(fn () => sendAs($user, new GetRecordRequest('Accounts', 'a-1')))->toThrow(ToolException::class)
        ->and($user->fresh()->isConnectedToSuiteCrm())->toBeTrue();
})->with([
    'SuiteCRM is down' => [fn () => MockResponse::make('Bad gateway', 502)],
    'the client secret is wrong' => [fn () => tokenError('invalid_client', 401)],
]);
